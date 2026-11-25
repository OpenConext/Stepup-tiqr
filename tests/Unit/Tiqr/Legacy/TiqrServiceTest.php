<?php

declare(strict_types = 1);

/**
 * Copyright 2026 SURFnet B.V.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Unit\Tiqr\Legacy;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Surfnet\GsspBundle\Service\AuthenticationService;
use Surfnet\Tiqr\Tiqr\Legacy\TiqrService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Tiqr_Service;
use Tiqr_StateStorage_StateStorageInterface;

final class TiqrServiceTest extends TestCase
{
    private Tiqr_Service&MockObject $tiqrService;
    private LoggerInterface&MockObject $logger;
    private AuthenticationService&MockObject $authenticationService;
    private Session $session;
    private TiqrService $service;

    protected function setUp(): void
    {
        $this->tiqrService = $this->createMock(Tiqr_Service::class);
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->authenticationService = $this->createMock(AuthenticationService::class);
        $this->session = new Session(new MockArraySessionStorage());
        $this->session->start();

        $request = new Request();
        $request->setSession($this->session);
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $this->service = new TiqrService(
            $this->tiqrService,
            $this->createMock(Tiqr_StateStorage_StateStorageInterface::class),
            $requestStack,
            $this->logger,
            'secret',
            'account',
            $this->authenticationService
        );
    }

    public function testIsNotAuthenticatedWhenNoUserAuthenticated(): void
    {
        $this->authenticationService->method('getNameId')->willReturn('user-a');
        $this->tiqrService->method('getAuthenticatedUser')->willReturn(null);

        $this->assertFalse($this->service->isAuthenticated());
    }

    public function testIsAuthenticatedWhenTheAuthenticatedUserIsTheUserOfTheAuthenticationRequest(): void
    {
        $this->authenticationService->method('getNameId')->willReturn('user-a');
        $this->tiqrService
            ->method('getAuthenticatedUser')
            ->with($this->session->getId())
            ->willReturn('user-a');
        $this->logger->expects($this->never())->method('error');

        $this->assertTrue($this->service->isAuthenticated());
    }

    public function testIsNotAuthenticatedWhenAnotherUserAuthenticatedInTheSameSession(): void
    {
        $this->authenticationService->method('getNameId')->willReturn('user-b');
        $this->tiqrService->method('getAuthenticatedUser')->willReturn('user-a');
        $this->logger->expects($this->once())->method('error');

        $this->assertFalse($this->service->isAuthenticated());
    }

    public function testIsNotAuthenticatedWhenTheUserOfTheAuthenticationRequestIsUnknown(): void
    {
        $this->authenticationService->method('getNameId')->willThrowException(new RuntimeException('No state'));
        $this->tiqrService->method('getAuthenticatedUser')->willReturn('user-a');
        $this->logger->expects($this->once())->method('error');

        $this->assertFalse($this->service->isAuthenticated());
    }
}
