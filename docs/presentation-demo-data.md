# UrbanCare presentation demo data

The presentation seeder creates a local, repeatable demonstration dataset using the existing UrbanCare models and relationships. It is restricted to `local` and `testing` environments. It never runs `migrate:fresh`, truncates a table, or deletes accounts outside the `presentation.*@urbancare.ma` namespace.

## Seed and reset

From the repository root, with the local Docker services running:

```powershell
docker compose -f deploy/local/compose.yml exec -u www-data -T main php artisan urbancare:demo-seed --no-interaction
docker compose -f deploy/local/compose.yml exec -u www-data -T main php artisan urbancare:demo-reset --no-interaction
```

`urbancare:demo-seed` is safe to rerun. It creates or refreshes 70 reports with `URB-PRES-2026-` references, updates only users whose emails begin with `presentation.`, localizes the existing reports marked `is_demo`, and installs photographs into the private Laravel storage disks. `urbancare:demo-reset` removes only those 70 presentation reports and the 21 presentation accounts. It keeps the built-in demo accounts, the existing 70 `URB-DM-2026-` reports, all other users/reports, and the downloaded asset files. The legacy demo report photographs remain upgraded to real photos after reset.

To load the catalog first on a new local database, follow the first-time setup in [deploy/local/README.md](../deploy/local/README.md), then run the seed command above.

## Demo accounts

| Role | Email | Password |
| --- | --- | --- |
| Administrator | `presentation.admin@urbancare.ma` | `DemoAdmin@2026` |
| Agent | `presentation.agent01@urbancare.ma` | `DemoAgent@2026` |
| Citizen | `presentation.citizen01@urbancare.ma` | `DemoCitizen@2026` |

All demo accounts use fictional identities. The database continues to authenticate these accounts through the normal login and role middleware.

## Photographs and attribution

The seeder copies verified local image files from `resources/demo-assets` to Laravel's private `local` and `report-photos` disks. Report photographs are representative examples for simulated reports; they are real photographs but are not claimed to have been taken at the report's Moroccan coordinates. Profile portraits are downloaded from the Random User Generator portrait set for mock/demo use. The source photographs, original locations, and attribution are documented below. Report files may be resized thumbnails, which is noted as an alteration under the applicable Creative Commons licenses.

| Local asset | Source and credit | License |
| --- | --- | --- |
| `reports/road-pothole.jpg` | [Pothole in village street](https://commons.wikimedia.org/wiki/File:Pothole_in_village_street_-_geograph.org.uk_-_7377592.jpg), Jonathan Hutchins | CC BY-SA 2.0 |
| `reports/road-repair.jpg` | [Pothole patching](https://commons.wikimedia.org/wiki/File:Pothole_patching.jpg), Michal Maňas | CC BY 3.0 |
| `reports/road-warning.jpg` | [Pothole Road Warning](https://commons.wikimedia.org/wiki/File:Pothole_Road_Warning.jpg), A Disappearing Act | CC BY-SA 2.0 |
| `reports/waste-fes.jpg` | [Garbage collection in the Fes Medina](https://commons.wikimedia.org/wiki/File:Garbage_Donkey.jpg), Fleur Viskovich | CC BY-SA 4.0 |
| `reports/waste-azemmour.jpg` | [Waste at the medina walls of Azemmour](https://commons.wikimedia.org/wiki/File:Azemmour_incivilit%C3%A9s_m%C3%A9dina-photo_Bertrand_SOUBEYRAND.jpg), Bertrand Soubeyrand | CC BY-SA 4.0 |
| `reports/lighting-broken.jpg` | [Damaged public street light](https://commons.wikimedia.org/wiki/File:Damaged_public_street_light,_Feijenoord,_Rotterdam_(2021)_03.jpg), Donald Trung Quoc Don | CC BY-SA 4.0 |
| `reports/lighting-lamppost.jpg` | [Broken lamppost](https://commons.wikimedia.org/wiki/File:Broken_lamppost_-_streetlight_collision_on_A899_Livingston_Road_-_geograph.org.uk_-_990599.jpg), Simon Johnston | CC BY-SA 2.0 |
| `reports/sidewalk-broken.jpg` | [Broken sidewalk](https://commons.wikimedia.org/wiki/File:2008-06-28_Broken_sidewalk.jpg), Ildar Sagdejev | CC BY-SA 3.0 |
| `reports/sidewalk-cracked.jpg` | [Cracked sidewalk 1](https://commons.wikimedia.org/wiki/File:Cracked_sidewalk_1.jpg), Downtowngal | CC BY-SA 4.0 |
| `reports/water-leak.jpg` | [Leaking gutter pipe](https://commons.wikimedia.org/wiki/File:2008-08-11_Leaking_gutter_pipe.jpg), Ildar Sagdejev | CC BY-SA 4.0 |
| `reports/water-main.jpg` | [Damaged water main](https://commons.wikimedia.org/wiki/File:Damaged_water_main,_Long_Lane,_SE1_-_geograph.org.uk_-_5914115.jpg), Robin Webster | CC BY-SA 2.0 |
| `reports/garden-pruning.jpg` | [Élagage en zone urbaine](https://commons.wikimedia.org/wiki/File:%C3%89lagage_en_zone_urbaine_2.jpg), Wenflou | CC0 1.0 |
| `reports/garden-worker.jpg` | [Woman Maintenance Worker at Botanical Garden](https://commons.wikimedia.org/wiki/File:Woman_Maintenance_Worker_-_Botanical_Garden_-_Singapore_(35650149296).jpg), Adam Jones | CC BY-SA 2.0 |
| `reports/drainage-overflow.jpg` | [Street Drainage Channel Overflow](https://commons.wikimedia.org/wiki/File:Street_Drainage_Channel_Overflow.jpg), Paul The Writer | CC0 1.0 |
| `reports/drainage-flooding.jpg` | [Flooding in streets](https://commons.wikimedia.org/wiki/File:Flooding_in_streets.jpg), Harvest | CC BY-SA 4.0 |
| `reports/sign-damaged.jpg` | [Vandalised road sign in Tallinn](https://commons.wikimedia.org/wiki/File:EU-EE-Tallinn-Pirita-Vandalised_road_sign.JPG), Dmitry G | Public domain (author release) |
| `reports/sign-adana.jpg` | [Vandalised traffic sign in Adana](https://commons.wikimedia.org/wiki/File:A_vandalised_traffic_sign_in_Adana.jpg), Fatih Renkligil | CC BY-SA 4.0 |
| `reports/street-marrakech.jpg` | [Traffic on Avenue Mohamed V, Marrakech](https://commons.wikimedia.org/wiki/File:Traffic_on_Avenue_Mohamed_V,_Marrakech,_2008.jpg) | CC0 1.0 |

The 60 portrait source files come from [Random User Generator portraits](https://randomuser.me/), whose [copyright page](https://randomuser.me/copyright) describes them as hand-picked from the authorized UI Faces section. The seed assigns a distinct portrait file to each of the 55 built-in and presentation demo accounts.
