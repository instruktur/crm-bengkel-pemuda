# Run this from an ELEVATED (Run as Administrator) PowerShell to make the RFM scheduler
# tasks run unattended (SYSTEM account) instead of requiring an interactive login.
# Only needed if this machine becomes a server that should run the scheduler even when
# nobody is logged in.

$tasks = @(
    "CRM Bengkel - RFM Calculate (Tgl 1)",
    "CRM Bengkel - RFM Calculate (Tgl 10)",
    "CRM Bengkel - RFM Calculate (Tgl 20)"
)

foreach ($t in $tasks) {
    schtasks /change /tn "$t" /ru SYSTEM
}

Write-Output "Done. Verify with: schtasks /query /tn `"CRM Bengkel - RFM Calculate (Tgl 1)`" /v /fo LIST"
