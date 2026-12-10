<xsl:stylesheet version="1.0"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
    xmlns:sitemap="http://www.sitemaps.org/schemas/sitemap/0.9"
    exclude-result-prefixes="sitemap">

    <xsl:output method="html" encoding="UTF-8" indent="yes" doctype-system="about:legacy-compat" />

    <xsl:variable name="base" select="'{{ rtrim(url('/'), '/') }}/'" />

    <xsl:template match="/">
        <html lang="en">
            <head>
                <meta charset="UTF-8" />
                <meta name="viewport" content="width=device-width, initial-scale=1" />
                <meta name="robots" content="noindex, follow" />
                <title>XML Sitemap — {{ config('app.name') }}</title>
                <style>
                    :root {
                        --safari-50: #faf6ee;
                        --safari-100: #f1e6cd;
                        --safari-500: #b17a34;
                        --safari-600: #93602a;
                        --safari-700: #744a24;
                        --ink-900: #1c1a17;
                        --ink-700: #423a34;
                        --ink-500: #7a7068;
                    }
                    * { box-sizing: border-box; }
                    body {
                        margin: 0;
                        background: var(--safari-50);
                        color: var(--ink-900);
                        font-family: 'Montserrat', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
                        font-size: 15px;
                        line-height: 1.5;
                    }
                    a { color: var(--safari-700); text-decoration: none; }
                    a:hover { color: var(--safari-600); text-decoration: underline; text-underline-offset: 2px; }
                    .hero { background: #1f1712; color: #fff; padding: 56px 16px 72px; }
                    .wrap { max-width: 1100px; margin: 0 auto; }
                    .eyebrow { font-size: 12px; font-weight: 600; letter-spacing: .18em; text-transform: uppercase; color: #d9b67a; margin: 0; }
                    h1 { font-family: 'Cormorant Garamond', Georgia, serif; font-weight: 600; font-size: clamp(28px, 5vw, 42px); line-height: 1.1; margin: 10px 0 14px; }
                    .hero p.lead { max-width: 640px; color: rgba(255,255,255,.8); margin: 0; }
                    .hero a { color: #f1d9a8; }
                    .card { background: #fff; border-radius: 18px; box-shadow: 0 10px 30px rgba(28,26,23,.08); border: 1px solid var(--safari-100); margin: -40px auto 48px; overflow: hidden; }
                    .toolbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 20px 24px; border-bottom: 1px solid var(--safari-100); }
                    .count { font-weight: 600; }
                    .count span { color: var(--safari-600); }
                    input[type=search] { width: 100%; max-width: 320px; padding: 10px 16px; border: 1px solid var(--safari-100); border-radius: 999px; font: inherit; background: var(--safari-50); outline: none; }
                    input[type=search]:focus { border-color: var(--safari-500); background: #fff; }
                    .table-wrap { overflow-x: auto; }
                    table { width: 100%; border-collapse: collapse; }
                    th { text-align: left; font-size: 11px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: var(--ink-500); padding: 12px 24px; background: var(--safari-50); white-space: nowrap; }
                    td { padding: 14px 24px; border-top: 1px solid #f4ede0; vertical-align: middle; }
                    tr:hover td { background: #fdfaf4; }
                    td.num { color: var(--ink-500); width: 1%; white-space: nowrap; font-variant-numeric: tabular-nums; }
                    td.url { word-break: break-all; }
                    td.meta { white-space: nowrap; color: var(--ink-700); font-variant-numeric: tabular-nums; }
                    .pill { display: inline-block; padding: 3px 10px; border-radius: 999px; background: var(--safari-100); color: var(--safari-700); font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; white-space: nowrap; }
                    .bar { display: inline-block; width: 60px; height: 6px; border-radius: 999px; background: var(--safari-100); vertical-align: middle; margin-right: 8px; overflow: hidden; }
                    .bar i { display: block; height: 100%; background: var(--safari-500); }
                    .empty { display: none; padding: 32px; text-align: center; color: var(--ink-500); }
                    footer { text-align: center; color: var(--ink-500); font-size: 13px; padding: 0 16px 40px; }
                    @@media (max-width: 640px) {
                        .hide-sm { display: none; }
                        td, th { padding-left: 16px; padding-right: 16px; }
                    }
                </style>
            </head>
            <body>
                <header class="hero">
                    <div class="wrap">
                        <p class="eyebrow">{{ config('app.name') }}</p>
                        <h1>XML Sitemap</h1>
                        <p class="lead">
                            This sitemap helps search engines like Google discover every page on our website.
                            Looking for something to read? Head back to the <a href="{{ url('/') }}">homepage</a>.
                        </p>
                    </div>
                </header>

                <main class="wrap" style="padding: 0 16px;">
                    <div class="card">
                        <div class="toolbar">
                            <div class="count"><span><xsl:value-of select="count(sitemap:urlset/sitemap:url)" /></span> URLs</div>
                            <input type="search" id="filter" placeholder="Filter pages…" aria-label="Filter pages" />
                        </div>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Page</th>
                                        <th class="hide-sm">Language</th>
                                        <th class="hide-sm">Section</th>
                                        <th class="hide-sm">Priority</th>
                                        <th class="hide-sm">Last Modified</th>
                                    </tr>
                                </thead>
                                <tbody id="rows">
                                    <xsl:for-each select="sitemap:urlset/sitemap:url">
                                        <xsl:variable name="localized" select="substring-after(sitemap:loc, $base)" />
                                        <xsl:variable name="language" select="substring-before(concat($localized, '/'), '/')" />
                                        <xsl:variable name="path" select="substring-after($localized, '/')" />
                                        <tr>
                                            <td class="num"><xsl:value-of select="position()" /></td>
                                            <td class="url">
                                                <a href="{sitemap:loc}"><xsl:value-of select="sitemap:loc" /></a>
                                            </td>
                                            <td class="meta hide-sm" style="text-transform: uppercase; font-weight: 600;"><xsl:value-of select="$language" /></td>
                                            <td class="hide-sm">
                                                <span class="pill">
                                                    <xsl:choose>
                                                        <xsl:when test="$path = ''">Home</xsl:when>
                                                        <xsl:when test="contains($path, '/')"><xsl:value-of select="translate(substring-before($path, '/'), '-', ' ')" /></xsl:when>
                                                        <xsl:otherwise><xsl:value-of select="translate($path, '-', ' ')" /></xsl:otherwise>
                                                    </xsl:choose>
                                                </span>
                                            </td>
                                            <td class="meta hide-sm">
                                                <xsl:if test="sitemap:priority">
                                                    <span class="bar"><i style="width: {sitemap:priority * 100}%"></i></span>
                                                    <xsl:value-of select="sitemap:priority" />
                                                </xsl:if>
                                            </td>
                                            <td class="meta hide-sm">
                                                <xsl:choose>
                                                    <xsl:when test="sitemap:lastmod"><xsl:value-of select="substring(sitemap:lastmod, 1, 10)" /></xsl:when>
                                                    <xsl:otherwise>—</xsl:otherwise>
                                                </xsl:choose>
                                            </td>
                                        </tr>
                                    </xsl:for-each>
                                </tbody>
                            </table>
                            <p class="empty" id="empty">No pages match your filter.</p>
                        </div>
                    </div>
                </main>

                <footer>© {{ config('app.name') }}</footer>

                <script>
                    <![CDATA[
                    (function () {
                        var input = document.getElementById('filter');
                        var rows = document.querySelectorAll('#rows tr');
                        var empty = document.getElementById('empty');
                        input.addEventListener('input', function () {
                            var term = input.value.toLowerCase().trim();
                            var visible = 0;
                            rows.forEach(function (row) {
                                var match = row.textContent.toLowerCase().indexOf(term) !== -1;
                                row.style.display = match ? '' : 'none';
                                if (match) { visible++; }
                            });
                            empty.style.display = visible ? 'none' : 'block';
                        });
                    })();
                    ]]>
                </script>
            </body>
        </html>
    </xsl:template>
</xsl:stylesheet>
