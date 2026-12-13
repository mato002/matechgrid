# Product branding integration

Product identities are stored on each `products` record. They are separate from the MatechGrid corporate settings and from other product records.

## Manage a product identity

In the admin dashboard, open **Products → Product branding**, choose a product, and upload its logo, square icon, favicon, and optional light/dark logo variants. Set that product's primary and secondary colours and an allowlisted font family. The public catalogue and product detail pages show the product mark with the fixed **By MatechGrid Softwares** endorsement.

## Independently deployed product applications

Configure the deployed application with its own product slug, for example `MATECHGRID_PRODUCT_SLUG=retail-suite`. Fetch that product's public manifest from:

```text
GET https://matechgrid.co.ke/api/products/{product-slug}/branding
```

Only published products return a manifest. Asset URLs are public storage URLs; the response includes product name/slug, logo/icon/favicon and light/dark logos, primary/secondary colours, selected font family, and the parent endorsement. The response is cacheable for five minutes at the browser and fifteen minutes at shared caches.

Each deployed app should load only the slug configured for that app, cache that manifest locally, and apply its values inside its own login and dashboard shell. For a light login/dashboard surface, prefer `assets.logo_dark`; for a dark surface, use `assets.logo_light`. Fall back to `assets.logo` and then `assets.icon`. Set the product favicon from `assets.favicon`, apply `colors.primary`, `colors.secondary`, and `font_family` as app-scoped CSS variables, and render the supplied parent endorsement. Do not read or overwrite MatechGrid's global logo, favicon, colours, or typography settings.

The public endpoint intentionally exposes identity metadata only. It does not expose product configuration, credentials, or operational data.
