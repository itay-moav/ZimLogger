<?php
declare(strict_types=1);

namespace ZimLogger\Demo;

/**
 * Stands for your database client. It remembers its last query, so that a full stack entry can show it.
 */
final class FakeDb{

    private string $last_query = '';

    /**
     * @param array<string,int> $stock cups left of each drink
     */
    public function __construct(private array $stock){}

    public function stock(string $drink):?int{
        $this->last_query = "SELECT cups FROM stock WHERE drink='{$drink}'";
        dbg($this->last_query);
        return $this->stock[$drink] ?? null;
    }

    public function take(string $drink,int $cups):void{
        $this->last_query = "UPDATE stock SET cups=cups-{$cups} WHERE drink='{$drink}'";
        dbg($this->last_query);
        $this->stock[$drink] = ($this->stock[$drink] ?? 0) - $cups;
    }

    /**
     * @return array<string,mixed>
     */
    public function debug_data():array{
        return ['last_query'=>$this->last_query,'stock'=>$this->stock];
    }
}
