<?php

namespace OHMedia\PageBundle\Tests;

use Doctrine\ORM\EntityManagerInterface;
use OHMedia\PageBundle\Entity\Page;
use OHMedia\SecurityBundle\Entity\User;
use OHMedia\SecurityBundle\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Routing\RouterInterface;

class FrontendPageTest extends WebTestCase
{
    private ?EntityManagerInterface $em;
    private ?RouterInterface $router;
    private ?UserRepository $userRepository;
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();

        $container = static::getContainer();

        $this->em = $container->get('doctrine')->getManager();

        $this->router = $container->get('router');

        $this->userRepository = $container->get(UserRepository::class);
    }

    public function testPages(): void
    {
        $pages = $this->em->getRepository(Page::class)->findAll();

        foreach ($pages as $page) {
            $path = $this->router->generate('oh_media_page_frontend', [
                'path' => $page->getPath(),
            ]);

            $crawler = $this->client->request('HEAD', $path);

            if (!$page->isPublished()) {
                $this->assertResponseStatusCodeSame(404);

                continue;
            } elseif ($page->isLocked()) {
                $this->assertResponseStatusCodeSame(403);

                continue;
            }

            $this->assertResponseIsSuccessful();

            if ($page->isHomepage()) {
                // TODO: assert ended up on homepage path
            } elseif ($page->isRedirectTypeInternal()) {
                // TODO: assert ended up on correct internal page
            } elseif ($page->isRedirectTypeExternal()) {
                // TODO: assert ended up on correct external page
            }
        }

        $testUser = $this->userRepository->findOneBy([
            'type' => User::TYPE_DEVELOPER,
        ]);

        $this->client->loginUser($testUser);

        foreach ($pages as $page) {
            if (!$page->isPublished() || !$page->isLocked()) {
                continue;
            }

            $path = $this->router->generate('oh_media_page_frontend', [
                'path' => $page->getPath(),
            ]);

            $crawler = $this->client->request('HEAD', $path);

            $this->assertResponseIsSuccessful();
        }
    }
}
