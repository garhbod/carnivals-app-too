---
id: TASK-00010
title: Remove role Column from team_members & team_invitations
status: Done
assignee: []
created_date: '2026-06-16 02:00'
labels:
  - multitenancy
  - migration
  - cleanup
dependencies: []
priority: medium
---

## Description

<!-- SECTION:DESCRIPTION:BEGIN -->
PRD Phase 1 success criterion 5: Drop `role` column from `team_members` and `team_invitations` since roles are now tracked in `model_has_roles`.

## Implementation completed:
- Created migration: adds `intended_role` to `team_invitations` (copies data from `role`), drops `role` from both tables
- Updated `Membership` model: removed `role` cast and fillable
- Updated `TeamInvitation` model: renamed to `intended_role`, added `intendedRole()` accessor returning TeamRole enum
- Updated `CreateTeam`: removed `role` from membership creation
- Updated `TeamMemberController::update()`: removed `role` update on membership
- Updated `TeamInvitationController::store()`: uses `intended_role` column
- Updated `TeamInvitationController::accept()`: reads `intendedRole()` for permission assignment
- Updated `TeamController::edit()`: reads `intended_role` for invitation display
- Updated `UserFactory`, `TeamInvitationFactory`, notification to use new column names
- Updated `attachMember()` test helper and all tests
<!-- SECTION:DESCRIPTION:END -->
