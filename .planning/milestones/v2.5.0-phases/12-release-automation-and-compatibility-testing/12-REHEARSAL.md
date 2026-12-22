# Controlled release rehearsal

The [candidate review](12-CANDIDATE.md) and [full report](12-RESULTS.json) come from the same clean Git revision. The local bundle digest was `71fc0b8cea6b57a0574ecad90a1c36ec6ebf12a1e630dc9d8b43479d308f6b4d`. The two independent exports and the earlier 124-job run produced the same ZIP and manifest. The final run included the extra spreadsheet test.

## Controlled GitHub behavior

Ran `python3 -B -m unittest discover -s tools/release -v` with ten passing tests. Then replayed the actual [publisher](../../../../tools/release/publish.py) in a clean checkout with the tested files and the in-memory GitHub substitute from [test_release.py](../../../../tools/release/test_release.py). Local files stood in for the Actions summary and output. Both contained the expected digest.

| Case | Outcome |
| --- | --- |
| Partial report during validation | Refused before any write |
| Failed job or deleted job in the finished report | Refused before any write |
| Withheld approval, wrong reviewer or environment, rejection, rerun or validation-only request | Refused before any write |
| Changed ZIP, manifest, notes, results or summary | Refused before any write |
| Wrong tag or changed master | Refused before any write |
| Tag moved during upload or incorrect asset digest | Refused before publishing the draft |
| Interrupted second upload | Resumed with the missing asset only and verified the published release again with no further writes |
| Approved final bundle | Created numeric tag at tested commit, created draft, uploaded both files, published, checked immutable state and verified both downloaded files byte for byte |
| Changed bytes on download | Reported a post-publication failure. A real immutable release would remain live |

## External state

The GitHub repository returned a required DavidZenz reviewer rule with self-review allowed, and immutable releases enabled. The last published version was 2.4.5 with a ZIP digest matching the local installation baseline. No hosted publication, release tag or approval was requested. The local bundle provides evidence for this revision only. A future dispatch must validate the then-current master and generate its own review.
