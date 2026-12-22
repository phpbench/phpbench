<?php

namespace PhpBench\Expression\NodeEvaluator;

use PhpBench\Data\DataFrame;
use PhpBench\Data\Exception\ColumnDoesNotExist;
use PhpBench\Data\Row;
use PhpBench\Expression\Ast\BooleanNode;
use PhpBench\Expression\Ast\DataFrameNode;
use PhpBench\Expression\Ast\Node;
use PhpBench\Expression\Ast\NullNode;
use PhpBench\Expression\Ast\PhpValueFactory;
use PhpBench\Expression\Ast\ScalarValue;
use PhpBench\Expression\Evaluator;

final class DataFrameEvaluator
{
    public const CONTEXT_VAR_NAME = 'context';

    /**
     * @param parameters $params
     *
     * @return mixed
     */
    public function evaluate(Evaluator $evaluator, DataFrameNode $frameNode, Node $accessNode, array $params, bool $nullSafe)
    {
        if ($accessNode instanceof ScalarValue) {
            try {
                return PhpValueFactory::fromValue($frameNode->dataFrame()->column($accessNode->value())->toValues());
            } catch (ColumnDoesNotExist $notExist) {
                if ($nullSafe) {
                    return new NullNode();
                }

                throw $notExist;
            }
        }

        return new DataFrameNode($this->filterDataFrame($evaluator, $frameNode->dataFrame(), $accessNode, $params));
    }
    /**
     * @param array<string,list<mixed>> $params
     */
    private function filterDataFrame(Evaluator $evaluator, DataFrame $dataFrame, Node $accessNode, array $params): DataFrame
    {
        return $dataFrame->filter(function (Row $row) use ($evaluator, $accessNode, $params) {
            $context = $row->toRecord();

            if (!array_key_exists(self::CONTEXT_VAR_NAME, $context)) {
                $context[self::CONTEXT_VAR_NAME] = $params;
            } else {
                trigger_error(sprintf(
                    'The `%s` name will become reserved in PHPBench 2.0. Use another name.',
                    self::CONTEXT_VAR_NAME,
                ), E_USER_DEPRECATED);
            }

            $result = $evaluator->evaluate($accessNode, $context);

            if (!$result instanceof BooleanNode) {
                return false;
            }

            return $result->value();
        });
    }
}
