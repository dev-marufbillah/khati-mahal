@echo off
cd /d "%~dp0"
for /d %%D in (tools\mariadb\mariadb-*) do set "DB=%~dp0%%D"
netstat -ano | findstr /c:"127.0.0.1:3307 " | findstr LISTENING >nul || (
  start "KHATI MAHAL database" /min "%DB%\bin\mariadbd.exe" --no-defaults "--datadir=%~dp0tools\data" --port=3307 --bind-address=127.0.0.1
  ping -n 6 127.0.0.1 >nul
)
netstat -ano | findstr /c:"127.0.0.1:8000 " | findstr LISTENING >nul || (
  start "KHATI MAHAL shop" /min /d "%~dp0hellosquare" "%~dp0tools\php\php.exe" artisan serve --host=127.0.0.1 --port=8000
  ping -n 4 127.0.0.1 >nul
)
start "" http://127.0.0.1:8000
