# Places data (bus, train and flight search)
`places-*.tsv.gz` is loaded into the `utt_places` table by `inc/places.php` whenever `places.json` has a new version.
Rebuild with `tools/build_places.py`. Sources:
- PIN codes and post offices: All India Pincode Directory, Department of Posts, data.gov.in (GODL-India licence, attribution needed; adapted), taken from npm `india-pincode`.
- Towns: GeoNames (CC BY 4.0), taken from npm `all-the-cities`.
- Railway stations: DataMeet `railways` (names updated by hand for renamed stations). Newest stations may be missing: customers can type any name.
- Airports: OurAirports (public domain), every open airport with an IATA code.
