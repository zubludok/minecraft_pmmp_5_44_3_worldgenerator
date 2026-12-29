<?php

declare(strict_types=1);

namespace WorldGenerator\Generator\Analysis\Geometry;

final class LayerFragment{
/* 	Фрагмент пласта после геометрического преобразования. 
	В нём хранятся объём, сглаженность, признак пустоты, положение, размеры и углы поворота. 
	Несколько фрагментов могут принадлежать одному TerrainLayer. */

    private int $id;
    private string $rock;

    private float $x;
    private float $y;
    private float $z;

    private float $width;
    private float $height;
    private float $depth;

    /** @var array{0:array{0:float,1:float,2:float},1:array{0:float,1:float,2:float},2:array{0:float,1:float,2:float}} */
    private array $rotationMatrix;

    private float $amount;
    private float $volume;
    private float $smoothness;
    private bool $void;
	
	private float $shapeDirectionX=0.0;
	private float $shapeDirectionZ=0.0;
	private float $frontRoundness=0.0;
	private float $tailLength=0.0;
	
	private array $sectorPivot=[0.0,0.0,0.0];
	private array $originalCenter=[0.0,0.0,0.0];
	private array $sectorRotationMatrix=[];
	private array $layerPivot=[0.0,0.0,0.0];
	private array $layerRotationMatrix=[];
	private array $volcanoPivot=[0.0,0.0,0.0];
	private array $volcanoRotationMatrix=[];
	private float $shapeHeight=0.0;

    public function __construct(
        int $id,
        string $rock,
        float $x,
        float $y,
        float $z,
        float $width,
        float $height,
        float $depth,
        float $rotationX,
        float $rotationY,
        float $rotationZ,
        float $amount,
        float $volume=0.0,
        float $smoothness=0.0,
        bool $void=false,
        array $rotationMatrix=[],
		float $shapeDirectionX=0.0,
		float $shapeDirectionZ=0.0,
		float $frontRoundness=0.0,
		float $tailLength=0.0,
		array $sectorPivot=[],
		array $originalCenter=[],
		array $volcanoPivot=[],
		array $volcanoRotationMatrix=[],
		float $shapeHeight=0.0,
		array $sectorRotationMatrix=[],
		array $layerPivot=[],
		array $layerRotationMatrix=[]
    ){
        $this->id=$id;
        $this->rock=$rock;

        $this->x=$x;
        $this->y=$y;
        $this->z=$z;

        $this->width=max(0.0,$width);
        $this->height=max(0.0,$height);
        $this->depth=max(0.0,$depth);

        $this->rotationMatrix=$rotationMatrix!==[]
            ?$this->normalizeMatrix($rotationMatrix)
            :$this->createEulerMatrix($rotationX,$rotationY,$rotationZ);

        $this->amount=max(0.0,$amount);
        $this->volume=max(0.0,$volume);
        $this->smoothness=max(0.0,min(1.0,$smoothness));
        $this->void=$void;
		$directionLength=sqrt($shapeDirectionX*$shapeDirectionX+$shapeDirectionZ*$shapeDirectionZ);
		if($directionLength>0.000001){
			$this->shapeDirectionX=$shapeDirectionX/$directionLength;
			$this->shapeDirectionZ=$shapeDirectionZ/$directionLength;
		}
		$this->frontRoundness=max(0.0,min(1.0,$frontRoundness));
		$this->tailLength=max(0.0,min(1.0,$tailLength));
		$this->sectorPivot=$sectorPivot!==[]?array_map("floatval",$sectorPivot):[
			$x+$width/2.0,
			$y+1.0+$height/2.0,
			$z+$depth/2.0
		];

		$this->originalCenter=$originalCenter!==[]?array_map("floatval",$originalCenter):[
			$x+$width/2.0,
			$y+1.0+$height/2.0,
			$z+$depth/2.0
		];

		$this->sectorRotationMatrix=$this->normalizeMatrix($sectorRotationMatrix!==[]?$sectorRotationMatrix:($rotationMatrix!==[]?$rotationMatrix:$this->identityMatrix()));
		$this->layerPivot=$layerPivot!==[]?array_map("floatval",$layerPivot):$this->originalCenter;
		$this->layerRotationMatrix=$this->normalizeMatrix($layerRotationMatrix!==[]?$layerRotationMatrix:$this->identityMatrix());
		$this->volcanoPivot=$volcanoPivot!==[]?array_map("floatval",$volcanoPivot):[
			$x+$width/2.0,
			$y+1.0+$height/2.0,
			$z+$depth/2.0
		];

		$this->volcanoRotationMatrix=$this->normalizeMatrix($volcanoRotationMatrix!==[]?$volcanoRotationMatrix:$this->identityMatrix());
		$this->shapeHeight=max(0.0,$shapeHeight>0.0?$shapeHeight:$height);
    }

    public function getId(): int{return $this->id;}
    public function getRock(): string{return $this->rock;}

    public function getX(): float{return $this->x;}
    public function getY(): float{return $this->y;}
    public function getZ(): float{return $this->z;}

    public function getWidth(): float{return $this->width;}
    public function getHeight(): float{return $this->height;}
    public function getDepth(): float{return $this->depth;}

    public function getRotationX(): float{return 0.0;}
    public function getRotationY(): float{return 0.0;}
    public function getRotationZ(): float{return 0.0;}

    /** @return array{0:array{0:float,1:float,2:float},1:array{0:float,1:float,2:float},2:array{0:float,1:float,2:float}} */
    public function getRotationMatrix(): array{return $this->rotationMatrix;}

    public function getAmount(): float{return $this->amount;}
    public function getVolume(): float{return $this->volume;}
    public function getSmoothness(): float{return $this->smoothness;}
    public function isVoid(): bool{return $this->void;}

    public function setPosition(float $x,float $y,float $z): void{
        $this->x=$x;
        $this->y=$y;
        $this->z=$z;
    }
	
    /* Переносит фрагмент как единое твёрдое тело.     
	 * Матрицы вращения остаются прежними, все центры и pivots смещаются
     * на тот же вектор, поэтому порядок секторного/слойного/вулканического
     * преобразования не меняется. */
    public function translate(float $dx,float $dy,float $dz): void{
        $this->x+=$dx;
        $this->y+=$dy;
        $this->z+=$dz;
        foreach(["sectorPivot","originalCenter","layerPivot","volcanoPivot"] as $property){
            $this->{$property}[0]+=$dx;
            $this->{$property}[1]+=$dy;
            $this->{$property}[2]+=$dz;
        }
    }

    public function setRotation(float $x,float $y,float $z): void{
        $this->rotationMatrix=$this->createEulerMatrix($x,$y,$z);
    }

    public function setRotationMatrix(array $matrix): void{
        $this->rotationMatrix=$this->normalizeMatrix($matrix);
    }

    private function normalizeMatrix(array $matrix): array{
        if(count($matrix)!==3){
            return $this->identityMatrix();
        }

        $result=[];
        for($row=0;$row<3;++$row){
            if(!isset($matrix[$row]) || count($matrix[$row])!==3){
                return $this->identityMatrix();
            }
            $result[$row]=[
                (float)$matrix[$row][0],
                (float)$matrix[$row][1],
                (float)$matrix[$row][2]
            ];
        }
        return $result;
    }

    private function createEulerMatrix(float $x,float $y,float $z): array{
        $rx=deg2rad($x);
        $ry=deg2rad($y);
        $rz=deg2rad($z);

        $cx=cos($rx);
        $sx=sin($rx);
        $cy=cos($ry);
        $sy=sin($ry);
        $cz=cos($rz);
        $sz=sin($rz);

        // Rz * Ry * Rx.
        return [
            [$cz*$cy,$cz*$sy*$sx-$sz*$cx,$cz*$sy*$cx+$sz*$sx],
            [$sz*$cy,$sz*$sy*$sx+$cz*$cx,$sz*$sy*$cx-$cz*$sx],
            [-$sy,$cy*$sx,$cy*$cx]
        ];
    }

    private function identityMatrix(): array{
        return [
            [1.0,0.0,0.0],
            [0.0,1.0,0.0],
            [0.0,0.0,1.0]
        ];
    }
	
	public function getShapeDirectionX(): float{return $this->shapeDirectionX;}
	public function getShapeDirectionZ(): float{return $this->shapeDirectionZ;}
	public function getFrontRoundness(): float{return $this->frontRoundness;}
	public function getTailLength(): float{return $this->tailLength;}
	
	public function getSectorPivot(): array{return $this->sectorPivot;}
	public function getOriginalCenter(): array{return $this->originalCenter;}
	public function getSectorRotationMatrix(): array{return $this->sectorRotationMatrix;}
	public function getVolcanoPivot(): array{return $this->volcanoPivot;}
	public function getVolcanoRotationMatrix(): array{return $this->volcanoRotationMatrix;}
	public function getShapeHeight(): float{return $this->shapeHeight;}
	public function getLayerPivot(): array{return $this->layerPivot;}
	public function getLayerRotationMatrix(): array{return $this->layerRotationMatrix;}
	
    /* AABB с учётом формы, вращения сектора, слоя и вулкана.
    * Возвращает float-координаты границ. */
    public function getAabb(): array{
        $center=$this->originalCenter;
        $halfX=$this->width/2.0;
        $halfY=$this->height/2.0;
        $halfZ=$this->depth/2.0;

        $shift=$this->tailLength*24.0*(abs($this->shapeDirectionX)+abs($this->shapeDirectionZ));
        $halfX+=abs($this->shapeDirectionX)*$shift;
        $halfZ+=abs($this->shapeDirectionZ)*$shift;
        $halfY=$halfY/max(0.35,1.0-0.65*$this->tailLength)+$this->frontRoundness*$this->shapeHeight;
        $minX=INF;$minY=INF;$minZ=INF;
        $maxX=-INF;$maxY=-INF;$maxZ=-INF;

        for($ix=-1;$ix<=1;$ix+=2){
            for($iy=-1;$iy<=1;$iy+=2){
                for($iz=-1;$iz<=1;$iz+=2){
                    $point=[
                        $center[0]+$ix*$halfX,
                        $center[1]+$iy*$halfY,
                        $center[2]+$iz*$halfZ
                    ];
                    $point=$this->transformPoint($point,$this->sectorPivot,$this->sectorRotationMatrix);
                    $point=$this->transformPoint($point,$this->layerPivot,$this->layerRotationMatrix);
                    $point=$this->transformPoint($point,$this->volcanoPivot,$this->volcanoRotationMatrix);
                    $minX=min($minX,$point[0]);$maxX=max($maxX,$point[0]);
                    $minY=min($minY,$point[1]);$maxY=max($maxY,$point[1]);
                    $minZ=min($minZ,$point[2]);$maxZ=max($maxZ,$point[2]);
                }
            }
        }

        return [
            "minX"=>$minX,"maxX"=>$maxX,
            "minY"=>$minY,"maxY"=>$maxY,
            "minZ"=>$minZ,"maxZ"=>$maxZ
        ];
    }

    private function transformPoint(array $point,array $pivot,array $matrix): array{
        $x=$point[0]-$pivot[0];
        $y=$point[1]-$pivot[1];
        $z=$point[2]-$pivot[2];
        return [
            $pivot[0]+$matrix[0][0]*$x+$matrix[0][1]*$y+$matrix[0][2]*$z,
            $pivot[1]+$matrix[1][0]*$x+$matrix[1][1]*$y+$matrix[1][2]*$z,
            $pivot[2]+$matrix[2][0]*$x+$matrix[2][1]*$y+$matrix[2][2]*$z
        ];
    }
	
	/* Итоговая матрица вращения фрагмента.
	 * Порядок соответствует getAabb(): сектор → слой → вулкан. */
	public function getCombinedRotationMatrix(): array{
		$sector=$this->sectorRotationMatrix;
		$layer=$this->layerRotationMatrix;
		$volcano=$this->volcanoRotationMatrix;
		$multiply=static function(array $a,array $b): array{
			$result=[];
			for($i=0;$i<3;++$i){
				for($j=0;$j<3;++$j){
					$result[$i][$j]=
						$a[$i][0]*$b[0][$j]+
						$a[$i][1]*$b[1][$j]+
						$a[$i][2]*$b[2][$j];
				}
			}
			return $result;
		};
		return $multiply($volcano,$multiply($layer,$sector));
	}
}