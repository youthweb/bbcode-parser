# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/).

## [Unreleased](https://github.com/youthweb/bbcode-parser/compare/1.10.0...master)

### Changed

- The PHPDoc declares the missing array value, property and return types; static analysis of a project may now report, for example, an implementation of `Visitor\VisitorCollectionInterface::addVisitor()` that returns a value, see [#109](https://github.com/youthweb/bbcode-parser/issues/109)

## [1.10.0](https://github.com/youthweb/bbcode-parser/compare/1.9.0...1.10.0) - 2026-11-26

### Changed

- The engine (`Engine`, `InputMode`, the public nodes and `TextReplacementListener`) is no longer `@experimental` and is covered by the [backward compatibility promise](docs/bc-promise.md), also its config keys and the Markdown syntax; the classes in `Parser\`, the renderers, extensions and listeners are `@internal`, and `Parser\SpikeHtmlRenderer` is now `Parser\BBCodeHtmlRenderer`, see [#144](https://github.com/youthweb/bbcode-parser/issues/144)

### Deprecated

- The parser built on `jbbcode/jbbcode`, replaced by the `Engine`: `Manager`, `Visitor\`, `Filter\` and the config keys `filter.image`, `filter.video`, `visitor.smiley`, `visitor.url`, `parse_smilies` and `parse_default`; creating a `Manager` and setting one of these keys triggers a silenced `E_USER_DEPRECATED` notice, see [#147](https://github.com/youthweb/bbcode-parser/issues/147)

### Added

- Engine: the tags `[h1]` to `[h6]` with the config key `parse_headlines`, rendered as `<h1>` to `<h6>` outside of a `<p>`, see [#142](https://github.com/youthweb/bbcode-parser/issues/142)

## [1.9.0](https://github.com/youthweb/bbcode-parser/compare/1.8.1...1.9.0) - 2026-11-24

### Added

- Experimental engine based on `league/commonmark` that builds a node tree from BBCode (`[b]`, `[i]`, `[url]`, `[code]`), marked `@experimental`, see [#44](https://github.com/youthweb/bbcode-parser/issues/44)
- Experimental engine: the inline tags `[b]`, `[i]`, `[u]` and the deprecated `[F]` and `[K]`, rendered as `<strong>`, `<em>` and `<u>`, see [#48](https://github.com/youthweb/bbcode-parser/issues/48)
- Experimental engine: the tags `[url]`, `[YWLINK]`, `[email]`, `[img]`, `[PIC]` and the linking of bare urls with the same config keys as the parser; an invalid or unsafe url renders as text, and the text of an `[email]` can no longer break out of the script of `protect_email`, see [#49](https://github.com/youthweb/bbcode-parser/issues/49)
- Experimental engine: the tags `[list]`, `[quote]`, `[q]`, the deprecated `[Z]` and `[noparse]`, rendered as valid HTML (a quote is no longer inside a `<p>`, lists and quotes nest up to five levels, the option of a quote is read up to the bracket and escaped), see [#50](https://github.com/youthweb/bbcode-parser/issues/50)
- Experimental engine: the tags `[color]`, `[size]`, `[video]`, `[v]` and `[youtube]` with the validation and config keys of the parser; a tag without content renders nothing, and the url of a video is linked with its text escaped, see [#51](https://github.com/youthweb/bbcode-parser/issues/51)
- Experimental engine: Markdown input and the entry point `Engine::toHtml()` with `InputMode` to choose BBCode or Markdown per call; both render through the same renderers, raw HTML is escaped, and headings and thematic breaks can be switched off, see [#52](https://github.com/youthweb/bbcode-parser/issues/52)
- Experimental engine: extension points for projects: `Engine` takes league extensions, the nodes of the tags are public (`@experimental`), and there are the nodes `Smiley`, `Username` and `TrustedHtml` and the base class `TextReplacementListener`; a renderer with a higher priority replaces the filters of the parser, see [docs/extension-points.md](docs/extension-points.md) and [#53](https://github.com/youthweb/bbcode-parser/issues/53)
- Experimental engine: `docs/engine-html-differences.md` lists the differences between the HTML of the parser and of the engine, checked by a back-to-back test over a synthetic corpus, see [#54](https://github.com/youthweb/bbcode-parser/issues/54)

### Changed

- Require `league/commonmark` ^2.0
- Require `youthweb/urllinker` ^2.3 (was ^1.4); its newer top-level-domain list changes which bare addresses such as `example.web` or `foo.helsinki` are turned into links
- Require `cache/void-adapter` ^3.0 (was ^1.1), so the library now requires `psr/cache` ^3: a cache pool given as the config option `cacheitempool` has to implement the `psr/cache` 3 interface (with return types), and a project that still has `psr/cache` 1 or 2 has to update it

### Fixed

- A bare url inside `[b]`, `[i]`, `[u]`, `[size]` and `[color]` is a link again and no longer shows the markup of the link as escaped text; the text around it stays escaped, see [#121](https://github.com/youthweb/bbcode-parser/issues/121)
- Stop raising PHP deprecations for `[color]`, `[email]`, `[list]`, `[q]`, `[size]` and `[url]` tags without a parameter (passing `null` to `trim()` and `preg_match()`); the produced HTML is unchanged

### Removed

- Support for PHP 7.4, 8.0 and 8.1; PHP 8.2 or newer is required
- Dependency on the abandoned `jakeasmith/http_build_url`

## [1.8.1](https://github.com/youthweb/bbcode-parser/compare/1.8.0...1.8.1) - 2026-11-24

### Security

- Escape the option of `[quote]`, `[q]` and `[Z]`, the content of `[video]`, `[v]`, `[youtube]`, `[url]`, `[img]` and `[pic]` and the text of protected email links in the output

## [1.8.0](https://github.com/youthweb/bbcode-parser/compare/1.7.1...1.8.0) - 2026-11-21

### Added

- Support for PHP 8.1, 8.2, 8.3, 8.4 and 8.5, the test suite runs on all of them
- A [backward compatibility promise](docs/bc-promise.md) that states which parts of the library are covered

### Changed

- Mark `Definition`, `DefinitionSet`, `Html`, `Validation` and `ValidationInterface` as `@internal`, they are not covered by the backward compatibility promise

### Fixed

- Declare the parameter of `Manager::__construct()` explicitly nullable, the implicit nullable type is deprecated in PHP 8.4

## [1.7.1](https://github.com/youthweb/bbcode-parser/compare/1.7.0...1.7.1) - 2021-11-24

### Fixed

- Don't escape HTML that is setted through a Visitor

## [1.7.0](https://github.com/youthweb/bbcode-parser/compare/1.6.0...1.7.0) - 2021-11-23

### Added

- New code definitions for bold, italic and underline

### Changed

- Replace Travic-CI with Github Actions

## [1.6.0](https://github.com/youthweb/bbcode-parser/compare/1.5.0...1.6.0) - 2021-03-05

### Added

- Add support for PHP 7.4 and 8.0

### Changed

- Drop support for PHP 7.2 and 7.3

## [1.5.0](https://github.com/youthweb/bbcode-parser/compare/1.4.1...1.5.0) - 2019-10-01

### Added

- Add support for PHP 7.3

### Changed

- Drop support for PHP 5.6, 7.0 and 7.1

### Fixed

- Fixed bug in multidimensional lists

## [1.4.1](https://github.com/youthweb/bbcode-parser/compare/1.4.0...1.4.1) - 2018-03-15

### Fixed

- Call visitors in Manager after parsing the text

## [1.4.0](https://github.com/youthweb/bbcode-parser/compare/1.3.0...1.4.0) - 2018-03-14

### Added

- The `Youthweb\BBCodeParser\Manager` constructor expects an optional `Youthweb\BBCodeParser\Visitor\VisitorCollectionInterface` object to add custom Vistors

## [1.3.0](https://github.com/youthweb/bbcode-parser/compare/1.2.1...1.3.0) - 2018-01-26

### Changed

- Update cache/void-adapter to 1.0
- Update youthweb/urllinker to 1.2
- Switch code style to PSR-2

## [1.2.1](https://github.com/youthweb/bbcode-parser/compare/1.2.0...1.2.1) - 2017-10-28

### Fixed

- Fixed case missmatches in `QuoteOption` and `YwlinkOption`

## [1.2.0](https://github.com/youthweb/bbcode-parser/compare/1.1.0...1.2.0) - 2017-06-28

### Changed

- Allow dependencies to cache/void-adapter 0.3 and 0.4

## [1.1.0](https://github.com/youthweb/bbcode-parser/compare/1.0.1...1.1.0) - 2016-09-06

### Added

- Autolink Urls without the need of [url]
- Escape all html characters
- VisitorInterface for injecting your custom Visitor
- Simple VisitorSmiley created as example
- PHP 7.1 support

### Changed

- Drop PHP 5.5 support

## [1.0.1](https://github.com/youthweb/bbcode-parser/compare/1.0.0...1.0.1) - 2016-05-05

### Added

- A PSR6 CacheItemPool can be injected via config

## [1.0.0](https://github.com/youthweb/bbcode-parser/compare/c4163941a543d79e2179fa54559ba06bc9e1f4a4...1.0.0) - 2016-05-04

### Added

- Initial version, separated from youthweb.net
