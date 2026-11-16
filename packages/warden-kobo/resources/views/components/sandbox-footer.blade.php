@props(['extra' => null])
{{-- The honesty notes of R17.1 to R17.3, the same in both apps. An app may add its own line (for example R17.4) in the slot. --}}
<footer {{ $attributes->class(['wk-sandbox-footer']) }}>
    <p>Runs on a deterministic Sandbox Processor Driver; no live Paystack.</p>
    <p>Paystack Split and Transfers do not give multi-day escrow on their own; holding customer funds in production needs a CBN-licensed escrow or trustee partner. This is a ledger and approval-gate package, not a deposit holder.</p>
    <p>Disputes are decided by a person.</p>
    {{ $slot }}
</footer>
