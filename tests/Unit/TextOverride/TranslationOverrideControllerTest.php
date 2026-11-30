<?php

declare(strict_types=1);

namespace Nowo\TranslationYamlToolsBundle\Tests\Unit\TextOverride;

use Nowo\TranslationYamlToolsBundle\Service\TranslationDefaultLocaleResolver;
use Nowo\TranslationYamlToolsBundle\Settings\TranslationYamlToolsConfig;
use Nowo\TranslationYamlToolsBundle\Tests\Fixtures\Settings\MutableConfigProvider;
use Nowo\TranslationYamlToolsBundle\Tests\Support\FormKitTestSupport;
use Nowo\TranslationYamlToolsBundle\TextOverride\Controller\TranslationOverrideController;
use Nowo\TranslationYamlToolsBundle\TextOverride\EditableTranslationKeys;
use Nowo\TranslationYamlToolsBundle\TextOverride\Html\StripTagsTranslationOverrideHtmlSanitizer;
use Nowo\TranslationYamlToolsBundle\TextOverride\Repository\TranslationOverrideRepository;
use Nowo\TranslationYamlToolsBundle\TextOverride\TranslationOverrideEditor;
use Nowo\TranslationYamlToolsBundle\TextOverride\TranslationOverrideLocales;
use Nowo\TranslationYamlToolsBundle\TextOverride\TranslationOverrides;
use Nowo\TranslationYamlToolsBundle\Ui\TranslationOverridePageFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Twig\Environment;

#[CoversClass(TranslationOverrideController::class)]
final class TranslationOverrideControllerTest extends TestCase
{
    public function testDeniesWithoutSecurityBundle(): void
    {
        $controller = $this->controller($this->createMock(TranslationOverrideRepository::class), ['ROLE_ADMIN']);
        $controller->setContainer(new Container());

        $this->expectException(AccessDeniedException::class);
        $controller->index(Request::create('/'));
    }

    public function testDeniesWhenNoRoleIsGrantedOrRolesAreEmpty(): void
    {
        foreach ([['ROLE_ADMIN', 'ROLE_EDITOR'], []] as $roles) {
            $checker = $this->createMock(AuthorizationCheckerInterface::class);
            $checker->method('isGranted')->willReturn(false);
            $container = new Container();
            $container->set('security.authorization_checker', $checker);
            $controller = $this->controller($this->createMock(TranslationOverrideRepository::class), $roles);
            $controller->setContainer($container);

            try {
                $controller->index(Request::create('/'));
                self::fail('Expected access denied.');
            } catch (AccessDeniedException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testGrantedEditorSaveRecordsUserIdentifier(): void
    {
        $checker = $this->createMock(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturnCallback(static fn (mixed $role): bool => $role === 'ROLE_EDITOR');
        $tokens = new TokenStorage();
        $tokens->setToken(new UsernamePasswordToken(new InMemoryUser('ana@example.com', null, ['ROLE_EDITOR']), 'main', ['ROLE_EDITOR']));
        $csrf = $this->createMock(CsrfTokenManagerInterface::class);
        $csrf->method('isTokenValid')->willReturn(true);
        $router = $this->createMock(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn('/texts/edit?key=site.a');
        $request = Request::create('/edit?key=site.a', 'POST', ['texts' => ['_token' => 'ok', 'en' => 'Edited']]);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack = new RequestStack([$request]);

        $container = new Container();
        $container->set('security.authorization_checker', $checker);
        $container->set('security.token_storage', $tokens);
        $container->set('security.csrf.token_manager', $csrf);
        $container->set('router', $router);
        $container->set('request_stack', $stack);
        $container->set('twig', $this->createStub(Environment::class));
        $container->set('form.factory', Forms::createFormFactoryBuilder()
            ->addTypes(FormKitTestSupport::types())
            ->addExtension(new HttpFoundationExtension())
            ->addExtension(new CsrfExtension($csrf))
            ->getFormFactory());

        $repository = $this->createMock(TranslationOverrideRepository::class);
        $repository->method('findOne')->willReturn(null);
        $repository->method('transactional')->willReturnCallback(static fn (callable $work): mixed => $work());
        $repository->expects(self::once())->method('persist')->with(self::callback(
            static fn ($row): bool => $row->getUpdatedBy() === 'ana@example.com' && $row->getValue() === 'Edited',
        ));
        $controller = $this->controller($repository, ['ROLE_ADMIN', 'ROLE_EDITOR']);
        $controller->setContainer($container);

        $response = $controller->edit($request);
        self::assertSame(302, $response->getStatusCode());
    }

    public function testMaxLengthIsReadFromTheSettingsPortPerRequest(): void
    {
        $checker = $this->createMock(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturn(true);
        $csrf = $this->createMock(CsrfTokenManagerInterface::class);
        $csrf->method('isTokenValid')->willReturn(true);
        $router = $this->createMock(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn('/texts/edit?key=site.a');
        $container = new Container();
        $container->set('security.authorization_checker', $checker);
        $container->set('security.csrf.token_manager', $csrf);
        $container->set('router', $router);
        $container->set('twig', $this->createStub(Environment::class));
        $container->set('form.factory', Forms::createFormFactoryBuilder()
            ->addTypes(FormKitTestSupport::types())
            ->addExtension(new HttpFoundationExtension())
            ->addExtension(new CsrfExtension($csrf))
            ->getFormFactory());

        $repository = $this->createMock(TranslationOverrideRepository::class);
        $repository->method('findOne')->willReturn(null);
        $repository->method('transactional')->willReturnCallback(static fn (callable $work): mixed => $work());
        $repository->expects(self::once())->method('persist');
        $provider   = new MutableConfigProvider(new TranslationYamlToolsConfig(overridesMaxLength: 3));
        $controller = $this->controller($repository, ['ROLE_ADMIN'], $provider);
        $controller->setContainer($container);

        $post = static function () use ($container): Request {
            $request = Request::create('/edit?key=site.a', 'POST', ['texts' => ['_token' => 'ok', 'en' => 'Edited']]);
            $request->setSession(new Session(new MockArraySessionStorage()));
            $container->set('request_stack', new RequestStack([$request]));

            return $request;
        };

        self::assertSame(422, $controller->edit($post())->getStatusCode(), 'Longer than the port limit (3): refused.');

        // Same controller instance (worker): the raised limit applies to the next request.
        $provider->config = new TranslationYamlToolsConfig(overridesMaxLength: 100);
        self::assertSame(302, $controller->edit($post())->getStatusCode());
    }

    /**
     * @param list<string> $roles
     */
    private function controller(TranslationOverrideRepository $repository, array $roles, ?MutableConfigProvider $config = null): TranslationOverrideController
    {
        $translator = new Translator('en');
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['site.a' => 'A'], 'en');
        $overrides = new TranslationOverrides($repository, new ArrayAdapter(), new StripTagsTranslationOverrideHtmlSanitizer());
        $locales   = new TranslationOverrideLocales(new TranslationDefaultLocaleResolver(new ParameterBag(['kernel.default_locale' => 'en'])));

        return new TranslationOverrideController(
            $overrides,
            new TranslationOverrideEditor($overrides, $translator, $locales),
            new EditableTranslationKeys(['messages' => ['site.']]),
            $translator,
            new TranslationOverridePageFactory($this->createStub(UrlGeneratorInterface::class)),
            $roles,
            false,
            5000,
            $config,
        );
    }
}
