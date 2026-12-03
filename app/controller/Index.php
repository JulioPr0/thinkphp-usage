<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\service\DashboardService;
use think\Response;

final class Index extends BaseController
{
    public function index(): Response
    {
        return $this->render('dashboard/index', (new DashboardService())->data());
    }
}
