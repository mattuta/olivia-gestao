@echo off
chcp 65001 >nul
title Olívia — Gestão
cd /d "%~dp0"

rem PHP do WAMP (o php do PATH é outra versão); sem ele, tenta o do PATH
set "PHP_DIR=C:\wamp64\bin\php\php8.4.27"
set "PHP=%PHP_DIR%\php.exe"
if not exist "%PHP%" set "PHP=php"
rem Apache do WAMP, só os binários: a configuração é a de servidor\apache.conf
set "APACHE_DIR=C:\wamp64\bin\apache\apache2.4.62.1"

echo Fazendo backup e atualizando o banco...
"%PHP%" artisan olivia:backup
"%PHP%" artisan migrate --force

rem Modo produção só para o uso real: caches num caminho próprio (o mesmo do servidor\apache.conf),
rem assim "php artisan test" e o desenvolvimento continuam sem cache
set "APP_ENV=production"
set "APP_DEBUG=false"
set "APP_CONFIG_CACHE=storage/framework/servidor/config.php"
set "APP_ROUTES_CACHE=storage/framework/servidor/routes.php"
set "APP_EVENTS_CACHE=storage/framework/servidor/events.php"
if not exist "storage\framework\servidor" mkdir "storage\framework\servidor"
if not exist "storage\servidor" mkdir "storage\servidor"
echo Preparando os caches...
rem Não usar "optimize": o cache de componentes do Filament fica em bootstrap\cache (compartilhado com os testes)
"%PHP%" artisan config:cache
"%PHP%" artisan route:cache
"%PHP%" artisan event:cache
"%PHP%" artisan view:cache

rem Agendador em outra janela (minimizada): faz o backup diário enquanto o sistema estiver ligado
start "Olívia — agendador (backup diário)" /min "%PHP%" artisan schedule:work

rem Cloudflare Tunnel (acesso pelo domínio, de fora da rede); usa %USERPROFILE%\.cloudflared\config.yml
set "CLOUDFLARED=C:\Program Files (x86)\cloudflared\cloudflared.exe"
set "TUNEL="
if exist "%CLOUDFLARED%" if exist "%USERPROFILE%\.cloudflared\config.yml" set "TUNEL=1"
if defined TUNEL (
    taskkill /IM cloudflared.exe /F >nul 2>&1
    start "Olívia — túnel (olivia.ofotograma.uk)" /min "%CLOUDFLARED%" tunnel run
)

echo.
if defined TUNEL echo Pela internet:     https://olivia.ofotograma.uk/admin
echo Neste computador:  http://127.0.0.1:8000/admin
echo No celular (mesmo Wi-Fi):
for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4"') do for /f "tokens=*" %%b in ("%%a") do echo                     http://%%b:8000/admin
echo.
echo Para desligar: feche esta janela, a do agendador e a do túnel.
echo.

rem Apache (várias requisições ao mesmo tempo); sem ele ou com erro na configuração, volta ao "artisan serve"
set "OLIVIA_DIR=%~dp0"
set "OLIVIA_DIR=%OLIVIA_DIR:~0,-1%"
set "OLIVIA_DIR=%OLIVIA_DIR:\=/%"
set "PHP_DIR_APACHE=%PHP_DIR:\=/%"
set "PATH=%PHP_DIR%;%PATH%"
set HTTPD="%APACHE_DIR%\bin\httpd.exe" -d "%APACHE_DIR%" -f "%~dp0servidor\apache.conf" -C "Define OLIVIA_DIR %OLIVIA_DIR%" -C "Define PHP_DIR %PHP_DIR_APACHE%"

if not exist "%APACHE_DIR%\bin\httpd.exe" goto serve
if not exist "%PHP_DIR%\php8apache2_4.dll" goto serve
%HTTPD% -t >nul 2>&1 || goto serve

rem Apache que ficou aberto de uma vez anterior (janela fechada à força)
if exist "storage\servidor\httpd.pid" (
    for /f %%p in (storage\servidor\httpd.pid) do taskkill /FI "PID eq %%p" /FI "IMAGENAME eq httpd.exe" /T /F >nul 2>&1
    del "storage\servidor\httpd.pid" >nul 2>&1
)

echo Servidor: Apache
%HTTPD%
goto fim

:serve
echo Servidor: artisan serve (Apache indisponível)
"%PHP%" artisan serve --host=0.0.0.0 --port=8000

:fim
