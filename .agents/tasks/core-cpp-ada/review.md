# Review: core-cpp-ada

Verdict: APPROVED. No blockers.

Evidence (commit messages; suites not re-run):
- C++ library: clean build, ctest 3/3 (ecore_tests, library_tests with JSON round trip, containment, cross references, record, enum, self-contained error listing all missing objects; shop_check). `make generate`/`tests-model` print only keep.
- Ada library: `. ~/setenv-gnat-alire-2.1.rc && alr build` OK; tests crate has an equivalent round trip, self-contained errors and Free/Finalize deallocation counts (container frees contained, not referenced; resource frees contents; object in both freed once); shop_check OK.
- shop.cdml compiles for both (C++ and Ada, plain and `-s json`).
- Generator fixes #1-#10 carried by "Fixes #N" in datamodel-tool commits only. Per-type dependency classification (`src/Code/Dependencies`) is shared by C++ and Ada; `cdt-merge-cpp`/`cdt-merge-ada` added with tests.
- PHP output: no `src/Code/Php` change; phpunit OK (20 tests); PHP regeneration 95 keep. The Parser.php change (native kind assignment) did not alter PHP output.
- Constraints: composer.json changes only the `bin` list (no version bump); no tags created (datamodel-core tags v0.1.0/v0.2.0 predate the work); no push evidenced; datamodel-core changed only in core-types.cdml (3 commits, 95 keep).
- Docs: doc/OUTPUT.md Known issues and TODO.md updated; the final report is in the docs commit message, as the plan says.
- Ada style: Pascal_Case, `ECore.Collection_Index` for vectors. A few local `Natural` counters in hand-written subunits are minor, not blockers.
