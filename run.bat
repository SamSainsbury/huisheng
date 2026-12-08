@echo off
chcp 65001 >nul
cd /d "%~dp0"

echo ============================================================
echo   汇晟财务云平台 启动
echo   主站          http://127.0.0.1:8101
echo   合作方网关    http://127.0.0.1:8102
echo ============================================================
echo.

if not exist "..\php81\php.exe" (
    echo [错误] 未找到便携 PHP：..\php81\php.exe
    pause
    exit /b 1
)

echo 正在启动主站 8101 ...
start "hsfin-main-8101" /b "..\php81\php.exe" -S 127.0.0.1:8101 -t public

echo 正在启动合作方网关 8102 ...
start "hsfin-bridge-8102" /b "..\php81\php.exe" -S 127.0.0.1:8102 -t "..\partner-hsfin-bridge\public"

echo.
echo 两个服务已在后台运行。
echo   主站       http://127.0.0.1:8101/index.php
echo   合作方网关 http://127.0.0.1:8102/index.php
echo.
echo 关闭服务：在任务管理器中结束对应的 php.exe 进程，
echo           或在命令行执行 netstat -ano ^| findstr :8101 找到 PID 后 taskkill /PID ^<PID^> /F
echo.
pause
