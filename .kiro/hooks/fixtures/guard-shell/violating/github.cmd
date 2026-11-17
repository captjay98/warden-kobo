gh pr merge 12
gh pr merge --squash
gh -R owner/repo pr merge 12 --admin
gh repo delete owner/repo --yes
gh api -X DELETE repos/o/r
gh api repos/o/r/pulls/1/merge --method PUT
