<?php
declare(strict_types=1);

namespace Radiant\Controllers;

use Radiant\Content\Site;
use Radiant\Http\Response;
use Radiant\Lab\Benchmark;
use Radiant\Lab\Maturity;
use Radiant\Lab\Simulators;
use Radiant\Security\RateLimiter;

/**
 * Instrumentele Business Lab: Maturity Assessment, Business Simulators, Business Benchmark.
 * Calculele se fac pe server, la trimiterea formularului (funcționează și fără JavaScript).
 * Nu se salvează nimic: răspunsurile și cifrele nu ajung în baza de date, în adrese sau în jurnale.
 */
final class LabController extends Controller
{
    private function limited(): bool
    {
        $ip = client_ip();
        if (RateLimiter::tooMany('lab_calc', $ip, 120, 3600)) {
            return true;
        }
        RateLimiter::hit('lab_calc', $ip);
        return false;
    }

    private function meta(string $title, string $description, string $path, bool $posted): array
    {
        return [
            'title' => $title . Site::titleSuffix(), 'description' => $description, 'canonical' => $path,
            'robots' => $posted ? 'noindex, nofollow' : 'index, follow',
        ];
    }

    public function maturity(): Response
    {
        $posted = $this->req->method === 'POST';
        $data = ['answers' => [], 'errors' => [], 'result' => null, 'limited' => false, 'nav' => '/business-lab'];
        if ($posted) {
            if ($this->limited()) {
                $data['limited'] = true;
            } else {
                $form = Maturity::read($this->req->post);
                $data['answers'] = $form['answers'];
                $data['errors'] = $form['errors'];
                if (!$form['errors']) {
                    $data['result'] = Maturity::score($form['answers']);
                }
            }
        }
        return $this->page('public/lab/maturity', $data, $this->meta(
            t('Maturity Assessment: maturitatea sistemului de management'),
            t('Evaluează în cinci minute cât de organizate și verificate sunt strategia, procesele, indicatorii, calitatea, responsabilitățile și datele firmei. Fără cont și fără e-mail.'),
            '/business-lab/maturitate', $posted));
    }

    public function simulators(): Response
    {
        $posted = $this->req->method === 'POST';
        $data = ['form' => null, 'result' => null, 'limited' => false, 'nav' => '/business-lab'];
        if ($posted) {
            if ($this->limited()) {
                $data['limited'] = true;
            } else {
                $data['form'] = Simulators::read($this->req->post);
                $data['result'] = Simulators::run($data['form']);
            }
        }
        return $this->page('public/lab/simulators', $data, $this->meta(
            t('Business Simulators: preț, prag de rentabilitate, încasări'),
            t('Trei simulatoare simple: cum se schimbă profitul la o modificare de preț sau volum, care este pragul de rentabilitate și câți bani se eliberează când încasezi mai repede.'),
            '/business-lab/simulatoare', $posted));
    }

    public function benchmark(): Response
    {
        $posted = $this->req->method === 'POST';
        $data = ['form' => null, 'result' => null, 'limited' => false, 'nav' => '/business-lab'];
        if ($posted && Benchmark::available()) {
            if ($this->limited()) {
                $data['limited'] = true;
            } else {
                $data['form'] = Benchmark::read($this->req->post);
                if (!$data['form']['errors']) {
                    $data['result'] = Benchmark::compare($data['form']['in']);
                }
            }
        }
        return $this->page('public/lab/benchmark', $data, $this->meta(
            t('Business Benchmark: compară firma cu sectorul'),
            t('Compară vânzările, valoarea adăugată, costul cu personalul și rata excedentului din exploatare cu media sectorului tău din România, din datele oficiale Eurostat.'),
            '/business-lab/benchmark', $posted));
    }
}
