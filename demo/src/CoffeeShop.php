<?php
declare(strict_types=1);

namespace ZimLogger\Demo;

/**
 * The app. It only calls the shortcuts, and does not know which handler is behind them.
 */
final readonly class CoffeeShop{

    private const int LOW_STOCK = 3;

    public function __construct(private FakeDb $db){}

    public function order(string $drink,int $cups):bool{
        dbgr('new order',['drink'=>$drink,'cups'=>$cups]);
        try{
            $stock = $this->db->stock($drink) ?? throw new \DomainException("We do not sell [{$drink}]");
            if($cups < 1 || $cups > $stock){
                warning("Can not serve {$cups} x {$drink}, {$stock} left");
                return false;
            }
            $this->db->take($drink,$cups);
            info("Served {$cups} x {$drink}");
            if($stock - $cups < self::LOW_STOCK){
                warning("Buy more {$drink}, " . ($stock - $cups) . ' left');
            }
            return true;
        }catch(\DomainException $e){
            error($e,true);//true: with the session, the request, the server and the subscribers
            return false;
        }
    }
}
