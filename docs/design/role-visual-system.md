# AksesKelas role visual system

## Source and scope

The role layouts take their visual direction from the supplied PNGs in `referensi/`: white and pale-blue learning surfaces, turquoise action accents, and deep navy identity/navigation. Existing AksesKelas marks are retained; Poppins is bundled locally for both web and Flutter. The references contain sample names, counts, testimonials, and content; those are not copied into application data.

## Decisions

- **Color and contrast:** use deep navy for identity and headings, saturated turquoise for the main visual accent, and coral, amber, and sky blue as small category markers. Pale blue and mint provide learning context while white remains the reading surface. Action text uses a darker teal for contrast; brighter colors stay on larger surfaces, borders, and icons.
- **Layout and hierarchy:** The desktop login follows the reference's photo-left/form-right split. Authenticated web roles use a white horizontal navigation header and wide content canvas, as in the supplied learning pages. Admin remains information-dense for school monitoring; Guru foregrounds the academic year and assigned classes; Siswa foregrounds the class image, activity summary, and a three-column material catalogue. Smaller screens keep the existing bottom navigation for students and collapse the other role navigation into a scrollable row.
- **Typography:** use bundled Poppins weights 400–800 for headings, body text, and controls so web and Flutter share the same geometric character without a runtime network font request.
- **Spacing and shape:** use restrained borders, moderate radii, and low-elevation surfaces to retain information density and avoid oversized decorative cards.
- **Icons and imagery:** preserve the existing book mark, Lucide sprite, and current student/login illustrations. Teacher pages use the local icon sprite; no reference stock content is copied.
- **Motion:** no new motion is added; reduced-motion preferences remain respected.

## Role distinction

Admin is organized around data and monitoring, Guru around current classes and teaching context, and Siswa around class identity and continuing study. Actions without a backend destination remain unavailable instead of being presented as functional controls. Reference photography, class names, counts, testimonials, and learning content are not copied as application data.
