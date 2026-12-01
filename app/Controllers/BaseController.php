<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\I18n\Time;
use Psr\Log\LoggerInterface;

/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
   /**
    * Instance of the main Request object.
    *
    * @var CLIRequest|IncomingRequest
    */
   protected $request;

   /**
    * An array of helpers to be loaded automatically upon
    * class instantiation. These helpers will be available
    * to all other controllers that extend BaseController.
    *
    * @var array
    */
   protected $helpers = [];

   /**
    * Be sure to declare properties for any property fetch you initialized.
    * The creation of dynamic property is deprecated in PHP 8.2.
    */

   protected $session;

   protected $generalSettings;

   /**
    * Constructor.
    */
   public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
   {
      // Do Not Edit This Line
      parent::initController($request, $response, $logger);

      // Preload any models, libraries, etc, here.

      $this->session = \Config\Services::session();
      $schoolConfigurations  = new \Config\School();
      $this->generalSettings = $schoolConfigurations::$generalSettings;


      // Passing global variable to views
      $view = \Config\Services::renderer();
      $view->setData(['generalSettings' => $this->generalSettings]);
   }

   protected function isValidDate(string $date): bool
   {
      if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
         return false;
      }

      try {
         return Time::createFromFormat('Y-m-d', $date)->format('Y-m-d') === $date;
      } catch (\Throwable) {
         return false;
      }
   }

   protected function denyAccess(bool $asJson = false): ResponseInterface
   {
      $response = $this->response->setStatusCode(403);

      if ($asJson) {
         return $response->setJSON([
            'status'  => 'error',
            'message' => 'Forbidden'
         ]);
      }

      return $response->setBody('Forbidden');
   }
}
