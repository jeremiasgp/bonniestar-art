# Bonnie Star Art — Public Launch v1.0

## Objective

Prepare the existing Bonnie Star Art website for its first official public release.

Production URL: https://bonniestar.art/

The website is a professional fine art portfolio aimed at art galleries, collectors and the general public.

Preserve the existing visual identity, simplicity and editorial approach. Artwork must remain the primary focus.

All implementation must comply with `AGENTS.md` and the relevant project Skills.

## Scope

### 1. Internationalization

Complete Spanish and English language support using the existing internationalization architecture.

Review:

- Navigation and interface strings.
- Artwork information.
- Administrative content.
- Image alternative text.
- Language selector and localized URLs.
- Document language attributes.
- Localized SEO metadata.

Identify missing translations and provide a list of content requiring editorial approval.

Do not invent artwork titles, translations or artistic descriptions.

### 2. SEO and social sharing

Review and implement missing SEO functionality:

- Localized page titles.
- Localized meta descriptions.
- Canonical URLs.
- Hreflang annotations.
- Open Graph metadata.
- Social sharing images.
- Twitter/X Cards.
- XML sitemap.
- Robots.txt.
- Site icon and favicon.

Prefer native WordPress capabilities. Avoid duplicated metadata or unnecessary plugins.

Metadata should be manageable through WordPress wherever appropriate.

#### Suggested homepage metadata

**Spanish**

Title: Bonnie Star | Artista visual – Óleo y acrílico

Description: Descubrí las obras originales de Bonnie Star, artista visual que explora el surrealismo y la pintura clásica a través del óleo y el acrílico.

**English**

Title: Bonnie Star | Fine Artist – Oil & Acrylic Paintings

Description: Explore original paintings by Bonnie Star, a visual artist blending surrealism and classical aesthetics through oil and acrylic painting.

#### Structured data

Evaluate the following Schema.org entities:

- `Person`
- `WebSite`
- `VisualArtwork`, where applicable.

Use only verified information. Do not generate fictional properties.

### 3. About page

Implement an About page in Spanish and English.

The page should support:

- Artist portrait.
- Biography.
- Artist statement.
- Optional downloadable portfolio PDF.

Content must be editable through WordPress.

Use the existing design tokens, typography and layout conventions.

Do not render empty optional sections.

Do not generate fictional biographical content.

### 4. Contact

Preserve the existing email-only contact mechanism.

The artist explicitly does not want a contact form.

Requirements:

- Preserve the existing email address.
- Verify the `mailto:` link.
- Ensure keyboard accessibility.
- Maintain the current minimal presentation.

Do not introduce contact forms, CAPTCHA, messaging widgets or external contact services.

### 5. Artwork presentation

Audit the existing artwork presentation and content model.

Evaluate support for:

- Title.
- Medium.
- Surface or support.
- Dimensions.
- Year of creation.
- Availability.
- Main image.
- Detail images.

Additional metadata must remain optional.

Preserve existing artwork content and gallery behavior.

Do not implement additional fields or change the content model without approval.

Do not display prices or introduce e-commerce functionality.

### 6. Performance

Audit the existing implementation for:

- Responsive image delivery.
- Appropriate `srcset` and `sizes` attributes.
- Image loading priorities.
- Lazy loading.
- Layout stability.
- CSS and JavaScript overhead.
- Font loading.
- Core Web Vitals.

Preserve artwork image quality and original files.

Implement only justified optimizations.

### 7. Accessibility and responsive behavior

Review the website against applicable WCAG 2.2 AA requirements.

Pay particular attention to:

- Semantic landmarks.
- Heading hierarchy.
- Color contrast.
- Keyboard navigation.
- Visible focus.
- Language selection.
- Gallery and lightbox interactions.
- Focus management.
- Reduced-motion preferences.
- Mobile, tablet and desktop layouts.

Preserve the original composition and proportions of artwork images.

### 8. Launch readiness

Review:

- Broken links.
- Missing translations.
- PHP and JavaScript errors.
- HTTPS and mixed content.
- Placeholder content.
- Search engine indexing configuration.
- Accidental exposure of sensitive information.

Keep indexing disabled during the testing phase.

Do not change production configuration, enable public indexing or deploy without explicit authorization.

## Out of scope

- E-commerce.
- Public artwork prices.
- Contact forms.
- Newsletter subscriptions.
- Blog functionality.
- Major visual redesign.
- New JavaScript frameworks.
- External font services.
- Unnecessary third-party plugins.
- Infrastructure changes.

## Optional future improvements

The following items must not block the initial release:

- Individual permanent artwork URLs.
- Additional artwork metadata.
- Downloadable PDF portfolio.
- Extended structured data.

Evaluate these items and document recommendations without implementing them unless explicitly approved.

## Acceptance criteria

- Spanish and English navigation and interface strings are complete.
- Editorial translation requirements are documented.
- Localized SEO metadata is correctly rendered without duplication.
- The About page is editable through WordPress.
- The existing email-only contact mechanism remains functional.
- Existing artwork content and gallery behavior are preserved.
- No unnecessary dependencies are introduced.
- Existing visual identity is preserved.
- Required project verification commands pass.
- Browser-based checks are performed or explicitly reported as pending.
- No commits, deployments or production configuration changes occur without authorization.

## Implementation process

Start with a read-only audit.

For each requirement, classify its current status as:

- Already implemented.
- Partially implemented.
- Missing.
- Requires editorial input.
- Requires technical approval.
- Deferred.

Produce an implementation plan grouped into independent phases.

Each phase must include:

- Objective.
- Proposed changes.
- Affected files.
- Architectural ownership.
- Acceptance criteria.
- Verification strategy.
- Risks or unresolved decisions.

Wait for approval before implementing changes.

Follow all repository conventions and verification requirements defined in `AGENTS.md`.