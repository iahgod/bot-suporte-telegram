<?php
namespace src;

class Config {
    const BASE_DIR = '/bots/bot-suporte/public_html';

    const DB_DRIVER = 'mysql';
    const DB_HOST = 'localhost';
    const DB_DATABASE = 'bot_suporte';
    CONST DB_USER = 'root';
    const DB_PASS = '';

    const ERROR_CONTROLLER = 'ErrorController';
    const DEFAULT_ACTION = 'index';

    //!EMAIL

    const HOST = '';
    const USER = '';
    const PASSWORD = '';
    const PORT = '';
    const SMTP_SECURE = '';
    const FROM_NAME = '';
    const FROM_EMAIL = '';
}