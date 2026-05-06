<?php

namespace App;

use Laudis\Neo4j\ClientBuilder;
use Laudis\Neo4j\Contracts\ClientInterface;

final class Neo4jSchemaService
{
    private const INTERNAL_LABEL = '__SchemaToken__';
    private const INTERNAL_TOKEN_TYPE = '__schemaTokenType';
    private const INTERNAL_NAME = '__schemaTokenName';

    private ClientInterface $client;

    public function __construct(?string $connectionString = null)
    {
        $dsn = $connectionString ?: getenv('NEO4J_CONNECTION') ?: 'bolt://neo4j:75351595@localhost:7687';

        $this->client = ClientBuilder::create()
            ->withDriver('bolt', $dsn)
            ->withDefaultDriver('bolt')
            ->build();
    }

    /**
     * @return array{labels: list<string>, relationships: list<string>, propertyKeys: list<string>}
     */
    public function listSchema(): array
    {
        return [
            'labels' => $this->runTokenQuery('CALL db.labels() YIELD label RETURN label AS name ORDER BY name', ['__SchemaToken__']),
            'relationships' => $this->runTokenQuery('CALL db.relationshipTypes() YIELD relationshipType RETURN relationshipType AS name ORDER BY name'),
            'propertyKeys' => $this->runTokenQuery('CALL db.propertyKeys() YIELD propertyKey RETURN propertyKey AS name ORDER BY name', [self::INTERNAL_TOKEN_TYPE, self::INTERNAL_NAME]),
        ];
    }

    /**
     * @return list<string>
     */
    private function runTokenQuery(string $query, array $hiddenNames = []): array
    {
        $result = $this->client->run($query);
        $names = [];

        foreach ($result as $record) {
            $name = (string) $record->get('name');
            if ($name !== '' && !in_array($name, $hiddenNames, true)) {
                $names[] = $name;
            }
        }

        return $names;
    }

    public function create(string $type, string $name): void
    {
        $name = $this->validateName($name);

        match ($type) {
            'labels' => $this->client->run(
                'MERGE (n:' . $this->escapeIdentifier($name) . ':' . self::INTERNAL_LABEL . ' {' . self::INTERNAL_TOKEN_TYPE . ': $type, ' . self::INTERNAL_NAME . ': $name})',
                ['type' => 'label', 'name' => $name]
            ),
            'relationships' => $this->client->run(
                'MERGE (a:' . self::INTERNAL_LABEL . ' {' . self::INTERNAL_TOKEN_TYPE . ': $startType, ' . self::INTERNAL_NAME . ': $name}) ' .
                'MERGE (b:' . self::INTERNAL_LABEL . ' {' . self::INTERNAL_TOKEN_TYPE . ': $endType, ' . self::INTERNAL_NAME . ': $name}) ' .
                'MERGE (a)-[r:' . $this->escapeIdentifier($name) . ' {' . self::INTERNAL_TOKEN_TYPE . ': $relType, ' . self::INTERNAL_NAME . ': $name}]->(b)',
                ['startType' => 'relationship-start', 'endType' => 'relationship-end', 'relType' => 'relationship', 'name' => $name]
            ),
            'propertyKeys' => $this->client->run(
                'MERGE (n:' . self::INTERNAL_LABEL . ' {' . self::INTERNAL_TOKEN_TYPE . ': $type, ' . self::INTERNAL_NAME . ': $name}) ' .
                'SET n.' . $this->escapeIdentifier($name) . ' = true',
                ['type' => 'property', 'name' => $name]
            ),
            default => throw new \InvalidArgumentException('Tipo de schema inválido.'),
        };
    }

    public function rename(string $type, string $oldName, string $newName): void
    {
        $oldName = $this->validateName($oldName);
        $newName = $this->validateName($newName);

        if ($oldName === $newName) {
            return;
        }

        match ($type) {
            'labels' => $this->renameLabel($oldName, $newName),
            'relationships' => $this->renameRelationship($oldName, $newName),
            'propertyKeys' => $this->renamePropertyKey($oldName, $newName),
            default => throw new \InvalidArgumentException('Tipo de schema inválido.'),
        };
    }

    public function delete(string $type, string $name): void
    {
        $name = $this->validateName($name);

        match ($type) {
            'labels' => $this->client->run('MATCH (n:' . $this->escapeIdentifier($name) . ') REMOVE n:' . $this->escapeIdentifier($name)),
            'relationships' => $this->client->run('MATCH ()-[r:' . $this->escapeIdentifier($name) . ']-() DELETE r'),
            'propertyKeys' => $this->client->run(
                'MATCH (n) WHERE n.' . $this->escapeIdentifier($name) . ' IS NOT NULL REMOVE n.' . $this->escapeIdentifier($name) . ' WITH count(n) AS nodeCount ' .
                'MATCH ()-[r]-() WHERE r.' . $this->escapeIdentifier($name) . ' IS NOT NULL REMOVE r.' . $this->escapeIdentifier($name) . ' RETURN nodeCount, count(r) AS relationshipCount'
            ),
            default => throw new \InvalidArgumentException('Tipo de schema inválido.'),
        };
    }

    private function renameLabel(string $oldName, string $newName): void
    {
        $this->client->run(
            'MATCH (n:' . $this->escapeIdentifier($oldName) . ') ' .
            'REMOVE n:' . $this->escapeIdentifier($oldName) . ' ' .
            'SET n:' . $this->escapeIdentifier($newName)
        );
    }

    private function renameRelationship(string $oldName, string $newName): void
    {
        $this->client->run(
            'MATCH (a)-[r:' . $this->escapeIdentifier($oldName) . ']->(b) ' .
            'CREATE (a)-[replacement:' . $this->escapeIdentifier($newName) . ']->(b) ' .
            'SET replacement = properties(r) ' .
            'DELETE r'
        );
    }

    private function renamePropertyKey(string $oldName, string $newName): void
    {
        $this->client->run(
            'MATCH (n) WHERE n.' . $this->escapeIdentifier($oldName) . ' IS NOT NULL ' .
            'SET n.' . $this->escapeIdentifier($newName) . ' = n.' . $this->escapeIdentifier($oldName) . ' ' .
            'REMOVE n.' . $this->escapeIdentifier($oldName) . ' WITH count(n) AS nodeCount ' .
            'MATCH ()-[r]-() WHERE r.' . $this->escapeIdentifier($oldName) . ' IS NOT NULL ' .
            'SET r.' . $this->escapeIdentifier($newName) . ' = r.' . $this->escapeIdentifier($oldName) . ' ' .
            'REMOVE r.' . $this->escapeIdentifier($oldName) . ' RETURN nodeCount, count(r) AS relationshipCount'
        );
    }

    private function validateName(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            throw new \InvalidArgumentException('Informe um nome válido.');
        }

        if (mb_strlen($name) > 120) {
            throw new \InvalidArgumentException('O nome deve ter no máximo 120 caracteres.');
        }

        return $name;
    }

    private function escapeIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
