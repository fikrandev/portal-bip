@echo off
title WA Gateway Keuangan BIP (Port 8002)
cd /d "%~dp0"
set PORT=8002
set WA_SERVER_NAME=WA Gateway Keuangan BIP
echo Menjalankan WA Gateway Keuangan BIP pada port 8002...
node server.js
pause
