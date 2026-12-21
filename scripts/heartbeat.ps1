# Heartbeat komputer operasional Portal S7B (Windows PowerShell)
# Contoh: .\heartbeat.ps1 -Code ABSEN-01 -Token "TOKEN_DARI_ENV_SERVER" -Url "https://absen.smkn7.web.id/device-heartbeat"
param(
    [Parameter(Mandatory = $true)][ValidateSet("ABSEN-01", "ABSEN-02", "LAYANAN-01")][string]$Code,
    [Parameter(Mandatory = $true)][string]$Token,
    [string]$Url = "https://absen.smkn7.web.id/device-heartbeat",
    [int]$IntervalSeconds = 60
)

while ($true) {
    try {
        $body = @{ code = $Code; hostname = $env:COMPUTERNAME } | ConvertTo-Json
        Invoke-RestMethod -Uri $Url -Method Post -Body $body -ContentType "application/json" `
            -Headers @{ "X-Device-Token" = $Token } -TimeoutSec 15 | Out-Null
    } catch {
        Write-Warning "$(Get-Date -Format 'HH:mm:ss') heartbeat gagal: $($_.Exception.Message)"
    }
    Start-Sleep -Seconds $IntervalSeconds
}
