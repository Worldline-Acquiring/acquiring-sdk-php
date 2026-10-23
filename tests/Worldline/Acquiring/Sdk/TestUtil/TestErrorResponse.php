<?php
namespace Worldline\Acquiring\Sdk\TestUtil;

use Worldline\Acquiring\Sdk\Domain\DataObject;

class TestErrorResponse extends DataObject
{
    /** @var string */
    public string $errorId;

    /** @var string */
    public string $errorMessage;

    public function toObject(): object
    {
        $object = parent::toObject();
        $object->errorId = $this->errorId;
        $object->errorMessage = $this->errorMessage;
        return $object;
    }

    public function fromObject(object $object): TestErrorResponse
    {
        parent::fromObject($object);
        $this->errorId = $object->errorId;
        $this->errorMessage = $object->errorMessage;
        return $this;
    }
}
