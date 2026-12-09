<?php

namespace GateKeeper\Tests;

use GateKeeper\Access\AbstractAccess;
use GateKeeper\GateKeeper;
use GateKeeper\Item\ItemInterface;
use GateKeeper\Model\ModelInterface;
use GateKeeper\Repository\DummyRepository;
use GateKeeper\Repository\RepositoryInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Service\ResetInterface;

class GateKeeperResetTest extends TestCase
{
	public function testResetKeepsRegisteredAccesses()
	{
		$gateKeeper = new GateKeeper($this->createRepository());
		$gateKeeper->addAccess($this->createRecordingAccess());

		$gateKeeper->reset();

		$this->assertTrue($gateKeeper->hasAccess('existing_gate'));
	}

	public function testResetDropsItemAndAttributesOfLastCheck()
	{
		$access     = $this->createRecordingAccess();
		$gateKeeper = new GateKeeper($this->createRepository());
		$gateKeeper->addAccess($access);
		$gateKeeper->hasAccess('existing_gate', $this->createMock(ItemInterface::class), ['id' => 1]);

		$gateKeeper->reset();

		$this->assertNull($access->getObject());
		$this->assertSame([], $access->getAttributes());
	}

	public function testItemOfLastCheckIsReusedWhenNoneIsPassedWithoutReset()
	{
		$item       = $this->createMock(ItemInterface::class);
		$access     = $this->createRecordingAccess();
		$gateKeeper = new GateKeeper($this->createRepository());
		$gateKeeper->addAccess($access);
		$gateKeeper->hasAccess('existing_gate', $item);

		$gateKeeper->hasAccess('existing_gate');

		$this->assertSame($item, $access->getObject());
	}

	public function testResetResetsResettableRepository()
	{
		$repository = new class extends DummyRepository implements ResetInterface {
			public $resets = 0;

			public function reset()
			{
				++$this->resets;
			}
		};
		$gateKeeper = new GateKeeper($repository);

		$gateKeeper->reset();

		$this->assertSame(1, $repository->resets);
	}

	public function testResetWorksWithRepositoryThatIsNotResettable()
	{
		$gateKeeper = new GateKeeper($this->createRepository());
		$gateKeeper->addAccess($this->createRecordingAccess());

		$gateKeeper->reset();

		$this->assertTrue($gateKeeper->hasAccess('existing_gate'));
	}

	/**
	 * @return RepositoryInterface
	 */
	private function createRepository()
	{
		$model = $this->createMock(ModelInterface::class);
		$model->method('getAccess')->willReturn('recording');

		$repository = $this->createMock(RepositoryInterface::class);
		$repository->method('get')->willReturn($model);

		return $repository;
	}

	/**
	 * @return AbstractAccess
	 */
	private function createRecordingAccess()
	{
		return new class extends AbstractAccess {
			public function getName()
			{
				return 'recording';
			}

			public function hasAccess()
			{
				return true;
			}

			public function getObject()
			{
				return $this->object;
			}

			public function getAttributes()
			{
				return $this->attributes;
			}
		};
	}
}
