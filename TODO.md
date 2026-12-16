# TODO

- 2026-12-16: Test `Typo3Instrumentation` (root span, disable flags) in a separate process or functional tests, because it hooks `Bootstrap::init` at autoload (from the unit test gap check).
- 2026-12-16: Fix the `createStub()` code style findings in `Tests/Unit/LogWriter/LogWriterTest.php`, because `composer ci:php:cs` fails on them (from the unit test gap check).
