# C2PA (Content Credentials) fixtures

- `C.jpg`: signed test image carrying a C2PA manifest (action `c2pa.created`,
  digital source type `algorithmicMedia`), taken from
  https://github.com/contentauth/c2pa-rs/blob/main/sdk/tests/fixtures/C.jpg
- `ocsp.jpg`, `polyglot_signed.jpg`, `C_with_CAWG_data.jpg`: further signed test
  images (AI-generated content with many manifests, `c2pa.actions.v2` /
  `c2pa.claim.v2` with a non-IPTC digital source type, and with a leading space
  in the digital source type respectively), taken from the same directory:
  https://github.com/contentauth/c2pa-rs/tree/main/sdk/tests/fixtures

PNG and WebP files are built by the tests, by embedding the manifest of `C.jpg`.
