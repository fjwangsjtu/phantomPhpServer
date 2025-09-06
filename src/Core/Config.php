<?php

namespace Phantom\Core;

/**
 * 配置管理类
 */
class Config
{
    private static $config = [];

    public static function get($key, $default = null)
    {
        $app = Application::getInstance();
        return $app->get($key, $default);
    }

    public static function all()
    {
        $app = Application::getInstance();
        return $app->config;
    }
}
