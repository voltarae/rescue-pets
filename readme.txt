=== Rescue Pets ===
Contributors: voltarae
Tags: animal rescue, adoption, pets, wagtopia, petfinder
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: AGPL-3.0-or-later
License URI: https://www.gnu.org/licenses/agpl-3.0.html

Adoptable pet listings for any animal rescue, synced from Wagtopia, shown in your own theme with every pet's whole photo.

== Description ==

* **Wagtopia sync:** add your Wagtopia shelter ID and the site checks once a day. New pets come in with every detail and photo. Pets that leave Wagtopia move to Happy Tails. No account, key or password is needed.
* **Petfinder sync (optional):** with the rescue's own Petfinder API key.
* **Everything Wagtopia sends:** breed, age, size, fee, good-with, vet care and story are laid out neatly, and any other detail shows in a "More about" list. Contact details, addresses and chip numbers are never shown.
* **Whole photos:** photos are never cropped, on cards, pages, the photo viewer or flyers.
* **Fits your theme:** uses your theme's fonts and main color. Works with block themes and classic themes.
* **Pet Manager:** staff with the "Rescue manager" role log in at yoursite.com/pet-manager/ to add animals, change status, add photos and print flyers, without the dashboard.
* **Printable flyers** with a QR code to each animal's page.
* **Edits are kept:** text written on your site is never overwritten by a sync. Untick "Keep updating" on any animal to stop changes.

== Setup ==

1. Plugins > Add New > Upload Plugin: upload rescue-pets.zip, then Activate.
2. Pets > Rescue settings: add your rescue's details, application links and your Wagtopia shelter ID. Tick "Check Wagtopia once a day" and Save.
3. Click "Check Wagtopia now".
4. Your list is at yoursite.com/pets/ (you can change the word in settings). Add it to your menu.
5. Give staff a login with the "Rescue manager" role.

Moving from the Sandy & the Crew theme: switch to your new theme, then use "Bring them over" at the top of Rescue settings. Every dog keeps its details, photos and web address, and it can be undone.

== Shortcodes ==

[rescue_pets] [rescue_happy_tails] [rescue_apply_button] [rescue_foster_button] [rescue_donate_buttons] [rescue_contact_info] [rescue_social_feed]

Options: [rescue_pets species="cat" limit="6" status="available,pending,soon"]

The Sandy & the Crew theme's shortcodes keep working: [dogs] [happy_tails] [apply_button] [foster_button] [donate_buttons] [social_feed] [contact_info].

== Theme authors ==

Override with single-rescue_pet.php / archive-rescue_pet.php (classic) or single-rescue_pet / archive-rescue_pet templates (block themes), calling rpets_render_single() and rpets_render_archive(). Set --rpets-accent to change the accent color.

== License ==

Copyright (C) 2026 Volta Rae. GNU Affero General Public License, version 3 or later. Each rescue's name, logo, photos and animal stories belong to that rescue. Pet listings synced from Wagtopia or Petfinder belong to the rescue that posted them. See LICENSE and NOTICE.md.

== Credits ==

QR codes: qrcode-generator by Kazuhiko Arase (MIT).
