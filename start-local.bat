@echo off
rem UniGo - test on your Windows laptop. Double-click this file.
cd /d "%~dp0"
set "PHP=php"
where php >nul 2>nul
if errorlevel 1 set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" if not "%PHP%"=="php" (
  echo.
  echo  PHP was not found. Install XAMPP from https://www.apachefriends.org  ^(PHP 8.2 or newer^)
  echo  into C:\xampp and double-click this file again.
  echo.
  pause
  exit /b 1
)
"%PHP%" tools\local-setup.php 8080
if errorlevel 1 ( pause & exit /b 1 )
start "" /min cmd /c "timeout /t 2 /nobreak >nul & start http://127.0.0.1:8080/"
"%PHP%" -S 127.0.0.1:8080
pause
