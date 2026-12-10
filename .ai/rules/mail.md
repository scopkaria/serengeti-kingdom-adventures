---
paths:
  - 'app/Mail/**'
---

# Mail

## Email images use the 'email' media conversion (JPEG)
Site conversions (thumb/card/hero) are WebP, which Outlook and some mail apps cannot show. Any image URL put in an email must use the 'email' conversion (JPEG, max 1200px), e.g. getFirstMediaUrl('featured_image', 'email') or SiteImages::url($key, 'email').
