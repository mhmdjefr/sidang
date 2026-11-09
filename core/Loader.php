<?php

class Loader
{
    public function view($path, $data = [])
    {
        extract($data);
        require __DIR__ . '/../' . $path;
    }

    public function model($name)
    {
        if (!preg_match('/^[A-Za-z]+$/', $name)) {
            throw new InvalidArgumentException("Invalid model name: {$name}");
        }

        $class = $name . 'Model';
        require_once __DIR__ . '/../models/' . $class . '.php';

        return new $class();
    }
}
