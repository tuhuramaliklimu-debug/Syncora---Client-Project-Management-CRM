# Brief: change the visual of the ScopeGuard module (Syncora CRM)

ScopeGuard = client change requests -> freelancer estimate (cost + days) -> client approves/rejects -> project budget & deadline updated.
Pages: /scope-guard (list + stats), /scope-guard/view (detail, estimate form, comparison, decision, timeline), /scope-guard/review (client decision).

Goal: a distinctive, memorable visual identity for ScopeGuard that still fits the app shell
(sidebar/topbar, palette #FFF2B2 yellow, #ABC6E7 soft blue, #FFE0BA peach, #FFF7D6 cream, #7FABD6 primary, #47B881 success, Inter).
The module's story is a "guard" over scope: the visual should make the 5-step workflow and the money/time impact of a change obvious at a glance.

Hard constraints (non-negotiable):
- Keep every route, form field, name, CSRF token, data-async/data-confirm hook, id (#estimate, sgCost, sgDays, sgExplanation, sgComment), and visible text the tests rely on.
- Only views in app/views/scope_guard/ and public/assets/css/scope_guard.css (+ scope_guard.js if needed) may change.
- Responsive to 390px wide, keyboard accessible, WCAG AA contrast, respects prefers-reduced-motion.
- ScopeGuard e2e suite (131 checks) must still pass.
