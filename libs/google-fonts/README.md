# Self-hosted Google Fonts

Local copies of the two site fonts, so pages look right without an internet connection.

| Font | Styles | Licence |
|---|---|---|
| [Cinzel](https://fonts.google.com/specimen/Cinzel) | variable weight 400–900 | SIL Open Font License 1.1 |
| [Lato](https://fonts.google.com/specimen/Lato) | 100, 300, 400, 700, 900, each upright and italic | SIL Open Font License 1.1 |

Files are WOFF2, latin and latin-ext subsets, downloaded from fonts.googleapis.com.
`fonts.css` holds the `@font-face` rules (paths are relative to this folder) and is loaded by
`includes/header.php`, `admin/includes/header.php` and `admin/login.php`.

The licence allows bundling and redistribution: https://openfontlicense.org
