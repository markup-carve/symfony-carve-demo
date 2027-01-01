# Report: locked packages and ids on the example pages

Base: `origin/main` at 7a8cfd1. Branch: `cloud/b18-symfony`.

## What changed

1. `chore: update the locked packages to the carve 0.2.4 stack`
   - `composer.lock`: 35 packages updated, none added or removed. carve-php 0.2.2 to 0.2.4, symfony-carve 0.2.1 to 0.2.3, Symfony 7.4.x to 7.4.28 (runtime 7.4.26, var-exporter 7.4.27), Twig 3.31.1 to 3.32.1, league/commonmark 2.10.12 to 2.13.2, masterminds/html5 2.12.0 to 2.15.1. No major version changed.
   - `composer.json`: the lowest versions are now carve-php 0.2.4 and symfony-carve 0.2.3, because the demo sets config keys that older releases reject.
   - `tests/FeatureCoverageTest.php` failed twice after the update: `CarveTools::importResult()` was on no page, and `roundtrip` and `lint` were not in `carve.yaml` (the test stops at the first missing key). The CarveTools page now shows import diagnostics and a lint rule that is turned on for one call, and the Render Options page shows `roundtrip`. `config/reference.php` was generated again by `cache:clear`.
2. `fix: give each rendered text on a page its own id prefix`
   - Includes, Outputs & Profiles, Render Options, Extensions, Safe Output, Syntax and the Live Editor preview now set `id_prefix`.
   - The previews that were rendered with `heading_ids: off` only to avoid repeated ids use a prefix instead and have their ids again.
   - New `tests/Controller/PageReferencesTest.php` reads the HTML of all 16 pages and of a submitted form. It reports an id that exists twice, and a target that is missing for `href="#..."`, `for`, `aria-labelledby`, `aria-controls` and the other attributes that hold ids.

## Changelog lines

- Update carve-php to 0.2.4, symfony-carve to 0.2.3 and the Symfony and Twig packages to their current patch releases, which clears all security advisories.
- Give each rendered text on a page its own id prefix, so no page has an id twice.

## Tests

| Check | Result |
|-------|--------|
| `vendor/bin/phpunit` on the base | 123 tests, 457 assertions, OK |
| `vendor/bin/phpunit` on the branch | 148 tests, 509 assertions, OK |
| `node --test tests/js/*.test.mjs` | 9 pass, 0 fail |
| `composer validate --no-check-publish` | valid |
| `composer audit --locked` | no advisories (base: 43 advisories in 14 packages) |
| `php bin/console cache:clear`, `lint:container`, `lint:twig templates` | OK, 17 Twig files |
| Smoke test of CI through the built-in server | 16 routes 200, `/diagram.svg` 200, empty form 422 with its message |
| `composer export-static` and `scripts/check-static-export.php dist /symfony-carve-demo` | OK |

PHP 8.3.6, Node 22. The repository has no PHPStan, code style or JavaScript lint setup, so there was none to run. The pages were compared as HTML and not looked at in a browser. The scripts from the CDN did not run, so ids that Mermaid and the other diagram libraries create in the browser are not checked.

## Repro

`vendor/bin/phpunit tests/Controller/PageReferencesTest.php`

With the new test file on the base (excerpt):

```
1) ...testEveryIdIsUniqueAndEveryReferenceHasATarget with data set "includes" ('includes')
+    0 => 'duplicate id: adm-1',
2) ...testTheFormPreviewKeepsItsPartsApart
+    0 => 'duplicate id: article_title',
+    1 => 'duplicate id: same',
Tests: 23, Assertions: 42, Failures: 2.
```

On the branch:

```
OK (23 tests, 42 assertions)
```

After a template change run `rm -rf var/cache/test` first: the test environment does not reload changed templates.

## Pages before and after

The static export of all 16 pages was compared three times: base, lock file only, final.

Lock file only, 14 pages are identical:

| Page | Difference | Cause |
|------|------------|-------|
| Console | `carve:render --format=markdown --preset=comment` writes `\# Release notes` instead of `# Release notes`, and `[img: A diagram\]` instead of `![A diagram](/diagram.svg)` | Correct. symfony-carve 0.2.3 applies the profile to Markdown output too. The comment profile has no headings or images, and C2-H-165 gives their plain text as `# ` and `[img: ALT]`. The backslashes keep it text in Markdown; CommonMark reads it back as `# Release notes` and `[img: A diagram]`. |
| Render Options | Another cache key in the cache card | The key holds the engine and bundle version. |

No difference looked wrong.

Changes of this branch, on top of the lock file:

| Page | Difference |
|------|------------|
| Includes | Prefixes `handbook-` and `broken-` (`account-` was there); the code example names `id_prefix` |
| Outputs & Profiles | Previews `full` and `article` have the heading id again, with the profile name as prefix |
| Render Options | Previews have ids with `variant-N-`; new `roundtrip: true` card, two config keys and a link for `lint.rules` |
| Extensions | Prefixes `configured-`, `plain-` and `static-`, also in the code panes; changed explanation |
| Safe Output | Second preview has the prefix `https-` |
| Syntax | Each example has its file name as prefix |
| CarveTools | New lint rule and import diagnostics examples |
| Twig Filter | The list of options is complete |
| Home | Version numbers |
| Live Editor after a submission | Prefixes `body-` and `comment-` |

Links from outside to an old fragment, such as `/syntax#Heading-1` or `/includes#Handbook`, no longer reach the heading. No link inside the demo used one.

## Points of the task that did not match

- symfony-carve 0.2.4 is not published. The newest release on Packagist and the newest tag is 0.2.3, which requires carve-php 0.2.4.
- There is no JavaScript lock file and no `package.json`. `npm audit` stops with `ENOLOCK`, so nothing was audited there. The browser libraries come from a CDN by major version.
- No advisory is left, so no package blocks one.
- `php-collective/djot` stays at 0.1.37 (newest 0.1.39): carve-php 0.2.4 conflicts with 0.1.38 and later. `theseer/tokenizer` stays at 1.3.1, because 2.x is a major version. Neither has an advisory.
- Twig Function renders two texts and has no prefix. Its ids are already unique, and existing tests require the plain ids `welcome-to-carve` and `Release-checklist`. Twig Filter also shows two texts, but the comment profile writes no ids for the second one. Diagrams has no ids.
- No rendering code changed here, so there is no rendering fix to time. The table shows what the update and the new option cost for 128 KB (best of 5, one machine):

| Input | Before | After | After, with `id_prefix` |
|-------|--------|-------|------------------------|
| Ordinary document | 194 ms | 188 ms | 194 ms |
| Repeated titled note | 134 ms | 136 ms | 172 ms |

## Boxes of the issues

Update the locked dependencies:

- Update `composer.lock`: done.
- Run `composer audit --locked`: done, it lists nothing.
- Compare the example pages: done, see above.

Small open points:

- `adm-1` more than once on the includes page: reproduced on the base and fixed.
- Three pages repeat ids of headings: needs nothing more. The base commit itself (7a8cfd1) fixed it by leaving ids out of the repeated previews. It did not reproduce on the base: the new test finds no repeated heading id there. The previews now have ids with a prefix.
- Found in addition: in the Live Editor, `{#article_title}` in the text took the id of the title field, and the same id in text and comment existed twice. Fixed.

## Spec files before and after

All 1,322 `.crv` and `.md` files of the spec repository went through `render()`, `format()` and `lint()` with the old and the new packages. The differences come from the engine, not from this repository. The reasons below are from the carve-php changelog and from samples of the differences; they were not checked line by line.

With `id_prefix`, removing the prefix from the HTML gives the same HTML as without the option for every file.

- HTML: 1 file, `spec/0.2/UPGRADING.md`, row U-171. The quote behind `alt=` is now a closing quote, because a straight quote behind an equals sign closes when a space follows.
- Formatted source: 43 files, 1,314 changed lines (old and new counted). The sampled lines differ in a backslash in front of a bare HTML tag, such as `\<Badge`. 0.2.4 keeps exactly one escape on text that a default lint rule reports.
- Lint: 98 files.
  - `markdown-table-separator-row`: 398 new findings in 82 files. The rule is new.
  - Gone: `fence-closer-indented` (17), `slash-emphasis-across-lines` (8) and `block-opener-overindented` (6), which are off by default since 0.2.3; `comment-shaped-emphasis` (4), which is narrower since 0.2.3.
  - `unattached-inline-attribute`: 27 old and 17 new findings. At least 10 are gone; the changelog does not name a reason.
  - The same number of old and new findings with another position or message, cause not examined: `markdown-strong-double-star` (48), `unresolved-reference-link` (12), `unresolved-footnote` (8), `heading-trailing-attribute` (5), `a11y/image-alt` (2), `bare-html-tag` (2), `bidi-control-in-source` (2), `broken-crossref` (1).

<details><summary>Files with another formatted source (43)</summary>

- MAINTAINING.md
- spec/0.2/writer.md
- spec/0.2/UPGRADING.md
- tests/fixtures/playground-upgrade/demo-0.1.crv
- tests/upgrade-replay/examples/edge-cases/0581-a-fence-that-leaves-a-closed-nested-item-opens-in-the-host-it-lands-in.md
- tests/upgrade-replay/examples/edge-cases/0462-include-directive-with-no-resolver-renders-literal.md
- docs/snippets.md
- docs/cheatsheet.md
- docs/playground.md
- docs/case-study/compatibility.md
- docs/case-study/syntax.md
- docs/upgrade-0-2.md
- docs/extensions.md
- docs/implementation-comparison-methodology.md
- docs/validation.md
- docs/includes.md
- docs/upgrade-0-2/footnotes.md
- docs/upgrade-0-2/comments.md
- docs/upgrade-0-2/links.md
- docs/upgrade-0-2/attributes.md
- docs/upgrade-0-2/metadata.md
- docs/upgrade-0-2/extensions.md
- docs/upgrade-0-2/headings.md
- docs/upgrade-0-2/tables.md
- docs/upgrade-0-2/cli.md
- docs/upgrade-0-2/includes.md
- docs/upgrade-0-2/lists.md
- docs/upgrade-0-2/inline.md
- docs/upgrade-0-2/html.md
- docs/upgrade-0-2/paragraphs.md
- docs/upgrade-0-2/code.md
- docs/upgrade-0-2/containers.md
- docs/upgrade-0-2/breaks.md
- docs/upgrade-0-2/descriptions.md
- docs/upgrade-0-2/escapes.md
- docs/extension-tutorial.md
- docs/whats-new-0-2.md
- docs/blocks-and-attributes.md
- docs/include-files.md
- docs/index.md
- docs/divergence-from-djot.md
- docs/terms.md
- docs/dismissed-syntax.md

</details>

<details><summary>Files with other lint findings (98)</summary>

- MAINTAINING.md
- spec/0.2/syntax-inline.md
- spec/0.2/trees/README.md
- spec/0.2/syntax-blocks.md
- spec/0.2/writer.md
- spec/0.2/import-html.md
- spec/0.2/extensions.md
- spec/0.2/source-layout.md
- spec/0.2/includes.md
- spec/0.2/html.md
- spec/0.2/STATUS.md
- spec/0.2/UPGRADING.md
- spec/0.2/data/README.md
- spec/0.2/tooling.md
- spec/0.2/ast.md
- spec/0.2/conformance/README.md
- README.md
- CHANGELOG-0.1.md
- VERSIONING.md
- tests/fixtures/playground-upgrade/demo-0.1.crv
- tests/upgrade-replay/examples/extensions.md
- tests/upgrade-replay/examples/edge-cases/0581-a-fence-that-leaves-a-closed-nested-item-opens-in-the-host-it-lands-in.md
- tests/upgrade-replay/examples/edge-cases/0618-captions-in-list-items-do-not-create-a-paragraph-gap.md
- tests/upgrade-replay/examples/edge-cases/0241-a-multi-line-raw-block-is-placed-at-its-opening-and-verbatim-after-it.md
- tests/upgrade-replay/examples/edge-cases/0442-a-marker-folds-only-strictly-between-the-item-s-base-and-content-column.md
- tests/upgrade-replay/examples/edge-cases/0081-paragraph-interruption.md
- tests/upgrade-replay/examples/edge-cases/1045-a-nested-code-body-keeps-its-literal-content-after-frame-stripping.md
- tests/upgrade-replay/examples/edge-cases/0584-a-fence-past-the-column-after-an-attribute-line-opens-on-its-authored-base.md
- tests/upgrade-replay/examples/edge-cases/0450-a-closed-fence-in-a-description-body-ends-it.md
- tests/upgrade-replay/examples/edge-cases/0901-a-fence-in-an-item-in-a-description-keeps-its-trailing-blank.md
- tests/upgrade-replay/examples/edge-cases/0134-footnote-definition-requires-an-inline-body.md
- tests/upgrade-replay/examples/edge-cases/0796-a-tab-past-an-off-stop-frame-column-is-measured-in-that-frame.md
- tests/upgrade-replay/examples/edge-cases/0323-a-block-attached-after-an-invisible-line-leaves-the-item-tight.md
- tests/upgrade-replay/examples/edge-cases/0172-attribute-braces-on-a-list-item-marker-line.md
- tests/upgrade-replay/examples/edge-cases/0412-a-lone-reference-image-at-column-0-in-every-spelling.md
- tests/upgrade-replay/examples/core.md
- resources/compat/01-assertions/README.md
- docs/snippets.md
- docs/streaming-parse.md
- docs/metadata-blocks.md
- docs/security.md
- docs/cheatsheet.md
- docs/code-highlighting.md
- docs/html-import.md
- docs/versioning.md
- docs/case-study/background.md
- docs/case-study/compatibility.md
- docs/case-study/syntax.md
- docs/upgrade-0-2.md
- docs/writer-escaping-strategy.md
- docs/migrate-from-markdown.md
- docs/performance.md
- docs/examples.md
- docs/ecosystem.md
- docs/diagrams.md
- docs/html-import-contract.md
- docs/extensions.md
- docs/implementation-comparison-methodology.md
- docs/profiles.md
- docs/validation.md
- docs/native-features-analysis.md
- docs/supported-path-matrix.md
- docs/command-line.md
- docs/includes.md
- docs/markup-languages.md
- docs/upgrade-0-2/includes.md
- docs/upgrade-0-2/ast.md
- docs/conformance.md
- docs/implementation-comparison.md
- docs/grammar.md
- docs/spec-history.md
- docs/ast-json.md
- docs/extension-tutorial.md
- docs/whats-new-0-2.md
- docs/comparison.md
- docs/experiments/definition-footnote-authored-bases.md
- docs/experiments/container-ownership.md
- docs/experiments/comment-classification.md
- docs/source-patches.md
- docs/ast-annotation-ranges.md
- docs/blocks-and-attributes.md
- docs/format-bridges.md
- docs/extension-contract.md
- docs/static-rendering-recipes.md
- docs/tree-merge.md
- docs/ast-source-layout.md
- docs/graceful-degradation.md
- docs/ast-provenance.md
- docs/get-started.md
- docs/decision-trace.md
- docs/index.md
- docs/divergence-from-djot.md
- docs/recipes.md
- docs/technical-rationale.md
- docs/tree-builders.md
- docs/ast-json-contract.md
- docs/parsing-ambiguities.md
- docs/dismissed-syntax.md

</details>

## Still open

- `templates/base.html.twig` pins carve-css 0.2.1 on the CDN; 0.2.3 is released. It is no lock file and changes the look of the pages, so it was left alone.
- `php-collective/djot` 0.1.38 and later wait for a carve-php release that accepts them.
- CI did not run for this branch, because its workflow starts on pull requests and on main only.

DONE
