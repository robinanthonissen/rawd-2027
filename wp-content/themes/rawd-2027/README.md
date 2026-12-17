# Wordpress Starter Theme
A starter theme for kicking off WP projects. It's based upon the [Timber framework](https://www.upstatement.com/timber/) for speeding up the development process.

## Download
Download this theme and add it to the "wp-content/themes" folder.

## Installation
Navigate to the theme folder and install npm packages. This will also install [composer](https://getcomposer.org/), a package manager for PHP. Install composer packages in the next step.
```
npm install or npm i
```
Wait for npm to finish installing, then:
```
composer install
```

## Development
Run the dev command
```
npm run dev
```
The development evironment uses Webpack to handle CSS, JS, SVG,... . [Browsersync](https://github.com/Browsersync/browser-sync) is included to reload the page automatically after a change has been made to CSS, JS, PHP & Twig files.

## Production
Make sure there is a .babelrc file in the root, this has options that will compile ES6 to ES5.
```
npm run build
```

## Documentation
[Timber](https://timber.github.io/docs/)

[composer](https://getcomposer.org/)

---

# RAWD 2027 — design → theme

The Claude Design file "RAWD homepage redesign" (homepage concept E + mobile, Diensten, Webdesign, Printing, Referenties, Contact, Privacyverklaring) is built as ACF blocks in this theme. Everything is mobile first and checked at 390, 768 and 1440 px.

## Quick start

```
npm install        # or: yarn
composer install
npm run build      # or: npm run dev
```

Activate **ACF Pro** and **Contact Form 7**, then fill the site with the content from the design:

```
wp rawd seed            # creates pages, images, menus, contact form, Website options
wp rawd seed --force    # overwrites the content of those pages again
```

No WP-CLI? Use **Gereedschap (Tools) → RAWD inhoud** in wp-admin. Afterwards: set the VAT number (Website → Company Info → VAT), replace the `#` links ("Bezoek de site", PDF links) and the `[...]` placeholders (Referenties → Meer projecten, Privacy → date and company name), and add a cookie policy page to the "Juridisch" menu.

## Title markup

Title fields understand a tiny bit of markup (Twig filter `rich`):

| Typed | Result |
|---|---|
| `*één stijl*` | italic with the blue → green gradient |
| `_Kraaienhorst_` | plain italic |
| `bij~u` | non-breaking space (keeps words together) |

## Blocks (category "RAWD Blocks")

| Block | Used for |
|---|---|
| Pagina-hero | All page heroes. Size: Groot (home), Pagina, Klein (juridisch). Optional arc illustration, buttons, anchor links, breadcrumb, big mockup below. |
| Uitgelicht project | "Geselecteerd werk" (stacked) and "Realisatie" case studies (split). Desktop + phone image, plus an optional combined image for small screens. |
| Diensten-kaarten | Service cards. Swipes horizontally on mobile with an indicator. Image fit: mockup / photo / logo on a panel. |
| Aanpak (foto + punten) | Portrait + gradient-labelled points. |
| Beeld + tekst rijen | Diensten rows and Referenties projects: number, tag, chips (one per line), project data, button, links. Alternates left/right. |
| Inbegrepen-lijst | "Hosting & zorg" (grid of titles) and "Eén pakket" (title + description rows). |
| Kenmerken (kolommen) | "Waarom RAWD?" / "Geen sjabloon…" columns with the short gradient line. |
| Stappenplan | 4 numbered steps. |
| Projectenraster | "Meer projecten" cards (logo or text). |
| Klantenlogo's | Logo strip; logos are managed once in **Website → Klantenlogo's** (with a height per logo to balance them optically). |
| Afbeelding + tekst | Image next to text with an underlined link. |
| Contact (formulier) | Contact details from Website options + Contact Form 7 form. |
| Tekst (editor) | Long text (privacy, cookies) in a reading column. |

Use the block's **Anchor** (Advanced panel) for in-page links such as `#werk`, `#diensten`, `#aanpak`.

## Footer contact section

Every page ends with "Laten we kennismaken, *bij een koffie*." and the contact details from Website options. Per page (sidebar → Pagina-instellingen) you can change that title or hide the section (Contact and Privacy hide it).

## Main menu

Give a menu item the CSS class `is-cta` (Screen Options → CSS classes) for the gradient underline, like "Contact" in the design.

## Contact Form 7 template

`seed/contact-form.html` is the form markup that matches the design (underlined fields, topic pills, gradient submit button). The seed creates the form; to make it by hand, paste that file in a new form and replace `{privacy_url}`.

## Notes

- Fonts (Fraunces + Inter) are self-hosted via `@fontsource-variable` — no request to Google Fonts.
- Timber 2 is required by `composer.lock`; the PHP templates now use the Timber 2 API (`Timber::get_post()`, `Timber::get_menu()`, `Timber::get_posts()`).
- `seed/images/` holds the images from the design (WebP); they are only needed for the seed.
