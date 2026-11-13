@echo off
chcp 65001 >nul
title Olívia — Gestão
cd /d "%~dp0"

rem PHP do WAMP (o php do PATH é outra versão); sem ele, tenta o do PATH
set "PHP=C:\wamp64\bin\php\php8.4.27\php.exe"
if not exist "%PHP%" set "PHP=php"

echo Fazendo backup e atualizando o banco...
"%PHP%" artisan olivia:backup
"%PHP%" artisan migrate --force

rem Agendador em outra janela (minimizada): faz o backup diário enquanto o sistema estiver ligado
start "Olívia — agendador (backup diário)" /min "%PHP%" artisan schedule:work

echo.
echo Neste computador:  http://127.0.0.1:8000/admin
echo No celular (mesmo Wi-Fi):
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do for /f "tokens=*" %%b in ("%%a") do echo                     http://%%b:8000/admin
echo.
echo Para desligar: feche esta janela e a do agendador.
echo.

"%PHP%" artisan serve --host=0.0.0.0 --port=8000
