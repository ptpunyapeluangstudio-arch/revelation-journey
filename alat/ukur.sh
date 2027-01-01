#!/usr/bin/env bash
# Mengukur kecepatan situs yang sudah tayang dengan Lighthouse, lalu melaporkannya di Actions.
# SEO di bawah 100 wajar selama situs masih disembunyikan dari Google.
set -uo pipefail
DOMAIN="${DOMAIN:-https://revelation-journey.com}"; T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
for x in "HP:/" "HP:/galeri.html" "HP:/turkiye.html" "Komputer:/"; do
  P=""; [ "${x%%:*}" = Komputer ] && P="--preset=desktop"
  timeout 90 npx --yes lighthouse@13 "$DOMAIN${x#*:}" $P --quiet --output=json --output-path="$T/h.json" --chrome-flags="--headless=new --no-sandbox" >/dev/null 2>&1
  node -e 'const j=require(process.argv[1]),a=j.audits,v=k=>a[k].displayValue;if(j.runtimeError)throw Error(j.runtimeError.code);console.log("::notice::"+process.argv[2]+" "+Object.values(j.categories).slice(0,4).map(c=>c.title+" "+Math.round(c.score*100)).join(", ")+"; server "+Math.round(a["server-response-time"]?.numericValue||0)+" ms, isi utama "+v("largest-contentful-paint")+", "+v("total-byte-weight"))' "$T/h.json" "$x" || echo "::warning::$x tidak terukur"
  rm -f "$T/h.json"
done
