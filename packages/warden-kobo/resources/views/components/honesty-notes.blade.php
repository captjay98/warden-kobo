{{-- The honesty notes of R17.1 to R17.3, verbatim, the same in both apps. Shown on the About this demo page, not in every footer. --}}
<ul {{ $attributes->class(['wk-honesty-notes']) }}>
    <li>Runs on a deterministic Sandbox Processor Driver; no live Paystack.</li>
    <li>Paystack Split and Transfers do not give multi-day escrow on their own; holding customer funds in production needs a CBN-licensed escrow or trustee partner. This is a ledger and approval-gate package, not a deposit holder.</li>
    <li>Disputes are decided by a person.</li>
    {{ $slot }}
</ul>
