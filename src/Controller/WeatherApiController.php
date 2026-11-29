<?php

namespace App\Controller;


use App\Entity\Measurment;
use App\Service\WeatherUtil;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
#use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

class WeatherApiController extends AbstractController
{
    public function __construct(
        private WeatherUtil $weatherUtil,
    ) {
    }
    #[Route('/api/v1/weather', name: 'app_weather_api', methods: ['GET'])]
    public function index(
        #[MapQueryParameter] ?string $country = null,
        #[MapQueryParameter] ?string $city = null,
        #[MapQueryParameter] string $format = 'json',
        #[MapQueryParameter('twig')] bool $twig = false
    ): Response {
        $measurments = $this->weatherUtil->getWeatherForCountryAndCity($country, $city);
        if ($twig) {
            $template = $format === 'csv'
                ? 'weather_api/index.csv.twig'
                : 'weather_api/index.json.twig';

            return $this->render($template, [
                'city' => $city,
                'country' => $country,
                'measurements' => $measurments,
            ]);
        }
        if ($format === 'csv') {
            $lines = [implode(',', ['city', 'country', 'date', 'celsius'])];
            foreach ($measurments as $m) {
                $lines[] = sprintf(
                    '%s,%s,%s,%s',
                    $city,
                    $country,
                    $m->getDate()->format('Y-m-d'),
                    $m->getCelsius(),
                    $m->getFahrenheit()
                );
            }
            return new Response(
                implode("\n", $lines),
                Response::HTTP_OK,
                ['Content-Type' => 'text/csv; charset=UTF-8']
            );
        }
        return $this->json([
            'city' => $city,
            'country' => $country,
            'measurments' => array_map(fn(Measurment $m) => [
                'date' => $m->getDate()->format('Y-m-d'),
                'celsius' => $m->getCelsius(),
                'fahrenheit' => $m->getFahrenheit()
            ], $measurments),
        ]);
    }

}
