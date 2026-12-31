# Pinterest pins

309 tall pins (1000 x 1500): every lesson guide, the seven worlds, the guided tours and every building page.
Pictures: `public/assets/pins/` (served at atlasofcities.org/assets/pins/, so Pinterest can fetch them).
Upload files: `week-01.csv` ... `week-09.csv`, 35 pins each (about 5 a day). Lessons, worlds and tours come first,
then the buildings, taking turns between the worlds.

## The boards (all made, Nov 20, 2026)

The upload puts each pin on a board by name (PIN_BOARDS in build/build.php), spelled exactly as on the account:

- Free Lessons for Teachers and Homeschool (lessons)
- Ancient Egypt for Kids, Ancient Rome for Kids, Medieval Kingdom for Kids, Heavenly City for Kids
- How a Town Works (Modern Town), Imagined Cities: Nature and Hope (Green World),
  Space for Kids: Moon and Mars (Robotic Future): older boards, kept rather than doubled

## Each week

Pinterest (business account) > Create > Create Pins in bulk > upload the next `week-NN.csv`. The "Publish date"
column is empty, so the pins go out as soon as they are uploaded. To spread a week over 5 days, fill that column
with dates (`2026-11-24T09:00:00`) before uploading.

## Remaking

The pin words come from the site's own data: `php build/build.php` writes `pins.json`, then
`php tools/make-pins.php` draws the missing pictures and rewrites the weekly files (`--redo` redraws them all).
Don't upload a week twice.

## Uploaded

- week-01: Nov 20, 2026 (Settings > Bulk create Pins, "Upload .csv file"; Pinterest says pins appear within about 2 hours)

## Automatic daily pins (owner, Nov 29, 2026)

"i want to schedule daily pins to be automatically posted without my go ahead for Atlas of Cities ... generate and
keep generating content." The Claude task `atlas-weekly-pinterest-pins` (Tuesdays 9 AM) does it with no OK:

- `php tools/pin-queue.php --next` writes `upload-next.csv`: the next 35 pins, 5 a day (8 AM, 11 AM, 2 PM, 5 PM, 8 PM)
  for the 7 days after the last scheduled day. The task uploads it in Pinterest's bulk create, then `--uploaded`
  records each pin in `posted.json` (file => publish date), so no pin goes out twice.
- When under 14 days wait (`--status`), the task writes new pins into `pins-extra.json` (fresh angles on live pages,
  facts only from the page), draws them with `make-pins.php`, pushes, then queues them.
- Pins about what the two shops sell come from `php tools/shop-pins.php` (words, day and board of each are in that file; the
  pictures are the products' own). Each has an `on` day: the queue gives it the 5 PM place from that day on, one a day at most.
- The week-NN.csv files are the old by-hand way; week-01 is in the ledger as Nov 20.
