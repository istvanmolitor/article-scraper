<?php

namespace App\Enums;

enum LinkType: string
{
    case RobotsTxt = 'robots_txt';
    case Sitemap = 'sitemap';
    case Article = 'article';
}
