<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK IT ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006-2016 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: yunwuxin <448901948@qq.com>
// +----------------------------------------------------------------------

namespace think\exception;

use Exception;
use think\console\Output;
use think\Container;
use think\Response;

class Handle
{
    protected $render;
    protected $ignoreReport = [
        '\\think\\exception\\HttpException',
    ];

    public function setRender($render)
    {
        $this->render = $render;
    }

    public function report(Exception $exception)
    {
        if (!$this->isIgnoreReport($exception)) {
            if (Container::get('app')->isDebug()) {
                $data = [
                    'file'    => $exception->getFile(),
                    'line'    => $exception->getLine(),
                    'message' => $this->getMessage($exception),
                    'code'    => $this->getCode($exception),
                ];
                $log = "[{$data['code']}]{$data['message']}[{$data['file']}:{$data['line']}]";
            } else {
                $data = [
                    'code'    => $this->getCode($exception),
                    'message' => $this->getMessage($exception),
                ];
                $log = "[{$data['code']}]{$data['message']}";
            }

            if (Container::get('app')->config('log.record_trace')) {
                $log .= "\r\n" . $exception->getTraceAsString();
            }

            Container::get('log')->record($log, 'error');
        }
    }

    protected function isIgnoreReport(Exception $exception)
    {
        foreach ($this->ignoreReport as $class) {
            if ($exception instanceof $class) {
                return true;
            }
        }
        return false;
    }

    public function render(Exception $e)
    {
        if ($this->render && $this->render instanceof \Closure) {
            $result = call_user_func_array($this->render, [$e]);
            if ($result) {
                return $result;
            }
        }

        if ($e instanceof HttpException) {
            return $this->renderHttpException($e);
        } else {
            return $this->convertExceptionToResponse($e);
        }
    }

    public function renderForConsole(Output $output, Exception $e)
    {
        if (Container::get('app')->isDebug()) {
            $output->setVerbosity(Output::VERBOSITY_DEBUG);
        }
        $output->renderException($e);
    }

    protected function renderHttpException(HttpException $e)
    {
        $status   = $e->getStatusCode();
        $template = Container::get('app')->config('http_exception_template');

        if (!Container::get('app')->isDebug() && !empty($template[$status])) {
            return Response::create($template[$status], 'view', $status)->assign(['e' => $e]);
        } else {
            return $this->convertExceptionToResponse($e);
        }
    }

    protected function convertExceptionToResponse(Exception $exception)
    {
        $debug = Container::get('app')->isDebug();
        
        if ($debug) {
            $data = [
                'name'    => get_class($exception),
                'file'    => $exception->getFile(),
                'line'    => $exception->getLine(),
                'message' => $this->getMessage($exception),
                'code'    => $this->getCode($exception),
                'trace'   => $exception->getTrace(),
                'source'  => $this->getSourceCode($exception),
                'datas'   => $this->getExtendData($exception),
                'tables'  => [
                    'GET Data'              => $_GET,
                    'POST Data'             => $_POST,
                    'Files'                 => $_FILES,
                    'Cookies'               => $_COOKIE,
                    'Session'               => isset($_SESSION) ? $_SESSION : [],
                    'Server/Request Data'   => $_SERVER,
                    'Environment Variables' => $_ENV,
                    'ThinkPHP Constants'    => $this->getConst(),
                ],
            ];
        } else {
            $data = [
                'code'    => $this->getCode($exception),
                'message' => $this->getMessage($exception),
            ];

            if (!Container::get('app')->config('show_error_msg')) {
                $data['message'] = Container::get('app')->config('error_message');
            }
        }

        while (ob_get_level() > 1) {
            ob_end_clean();
        }

        $data['echo'] = ob_get_clean();
        ob_start();

        extract($data);
        
        // 直接使用绝对路径，避免 Env::get() 问题
        $exceptionTpl = dirname(__DIR__, 4) . '/tpl/think_exception.tpl';
        if (file_exists($exceptionTpl)) {
            include $exceptionTpl;
        } else {
            echo '<html><head><title>Error</title></head><body>';
            echo '<h1>Error: ' . htmlspecialchars($message) . '</h1>';
            echo '<p>File: ' . htmlspecialchars($file) . ' on line ' . $line . '</p>';
            if ($debug) {
                echo '<pre>' . print_r($trace, true) . '</pre>';
            }
            echo '</body></html>';
        }

        $content = ob_get_clean();
        $response = Response::create($content, 'html');

        if ($exception instanceof HttpException) {
            $statusCode = $exception->getStatusCode();
            $response->header($exception->getHeaders());
        }

        if (!isset($statusCode)) {
            $statusCode = 500;
        }
        $response->code($statusCode);

        return $response;
    }

    protected function getMessage(Exception $exception)
    {
        $message = $exception->getMessage();
        return $message;
    }

    protected function getCode(Exception $exception)
    {
        $code = $exception->getCode();
        return $code;
    }

    protected function getSourceCode(Exception $exception)
    {
        $lines = [];
        $source = [];

        try {
            $first = $exception->getLine() - 5;
            $last  = $exception->getLine() + 5;
            $file  = $exception->getFile();

            if (is_file($file)) {
                $content = file($file);
                $lines   = range($first, $last);
                foreach ($lines as $i) {
                    $source[$i] = isset($content[$i - 1]) ? $content[$i - 1] : '';
                }
            }
        } catch (\Exception $e) {
        }

        return [
            'first'  => $first,
            'source' => $source,
        ];
    }

    protected function getExtendData(Exception $exception)
    {
        $data = [];
        if ($exception instanceof \think\Exception) {
            $data = $exception->getData();
        }
        return $data;
    }

    protected function getConst()
    {
        return [
            'THINK_VERSION'    => THINK_VERSION,
            'THINK_START_TIME' => THINK_START_TIME,
            'THINK_START_MEM'  => THINK_START_MEM,
            'NOW_TIME'         => date('Y-m-d H:i:s'),
        ];
    }
}
