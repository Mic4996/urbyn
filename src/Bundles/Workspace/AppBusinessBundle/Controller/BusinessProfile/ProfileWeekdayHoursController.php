<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Controller\BusinessProfile;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_BUSINESS_MANAGER')]
class ProfileWeekdayHoursController extends AbstractController
{
}