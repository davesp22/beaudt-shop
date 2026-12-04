swissqrbill.min.js : bundle navigateur de swissqrbill 4.4.4 (MIT, Roger Schönbächler), module svg.
Reconstruire : npm i swissqrbill@4.4.4 esbuild, puis
  echo "import { SwissQRBill } from \"swissqrbill/svg\"; window.BeaudtQRBill = { SwissQRBill };" > entry.js
  npx esbuild entry.js --bundle --minify --format=iife --target=es2019 --outfile=swissqrbill.min.js
